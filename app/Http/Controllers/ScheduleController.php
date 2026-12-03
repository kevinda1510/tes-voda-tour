<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\CrewMember;
use App\Models\Job;
use App\Models\JobCrew;
use App\Models\JobStatusHistory;
use App\Models\User;
use App\Services\ActivityLogService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ScheduleController extends Controller
{
    public function __construct(private readonly ActivityLogService $activityLogService)
    {
    }

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $viewMode = (string) $request->query('view', 'month'); // month | week | day
        $dateInput = (string) $request->query('date', '2026-12-04');

        try {
            $anchor = Carbon::parse($dateInput);
        } catch (\Throwable) {
            $anchor = Carbon::parse('2026-12-04');
        }

        if ($viewMode === 'week') {
            $rangeStart = $anchor->copy()->startOfWeek(Carbon::MONDAY);
            $rangeEnd = $rangeStart->copy()->addDays(6);
        } elseif ($viewMode === 'day') {
            $rangeStart = $anchor->copy()->startOfDay();
            $rangeEnd = $anchor->copy()->endOfDay();
        } else {
            $monthStart = $anchor->copy()->startOfMonth();
            $rangeStart = $monthStart->copy()->startOfWeek(Carbon::MONDAY);
            $rangeEnd = $anchor->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
        }

        $jobsQuery = Job::query()
            ->with(['client', 'crewAssignments.crewMember'])
            ->where('status', '!=', 'Dibatalkan')
            ->whereBetween('job_date', [$rangeStart->toDateString(), $rangeEnd->toDateString()])
            ->orderBy('job_date')
            ->orderBy('start_time');

        if ($user->isStaff()) {
            $jobsQuery->whereHas('crewAssignments.crewMember', static fn ($q) => $q->where('user_id', $user->id));
        }

        $jobs = $jobsQuery->get();

        // Detect crew schedule conflicts (same date & overlapping time)
        $conflicts = [];
        $allScheduled = Job::query()
            ->with(['client', 'crewAssignments.crewMember'])
            ->where('status', '!=', 'Dibatalkan')
            ->where('status', '!=', 'Selesai')
            ->whereBetween('job_date', [$rangeStart->toDateString(), $rangeEnd->toDateString()])
            ->get();

        $byCrewDate = [];
        foreach ($allScheduled as $job) {
            foreach ($job->crewAssignments as $assignment) {
                $key = $assignment->crew_member_id.'|'.$job->job_date->toDateString();
                $byCrewDate[$key][] = [
                    'crew_name' => $assignment->crewMember?->name ?? 'Kru',
                    'job' => $job,
                ];
            }
        }
        foreach ($byCrewDate as $entries) {
            if (count($entries) > 1) {
                for ($i = 0; $i < count($entries); $i++) {
                    for ($j = $i + 1; $j < count($entries); $j++) {
                        $j1 = $entries[$i]['job'];
                        $j2 = $entries[$j]['job'];
                        $s1 = $j1->start_time ?? '00:00:00';
                        $e1 = $j1->end_time ?? '23:59:59';
                        $s2 = $j2->start_time ?? '00:00:00';
                        $e2 = $j2->end_time ?? '23:59:59';
                        if ($s1 < $e2 && $s2 < $e1) {
                            $conflicts[] = "{$entries[$i]['crew_name']} bentrok pada {$j1->job_date->format('d M Y')}: {$j1->title} & {$j2->title}";
                        }
                    }
                }
            }
        }
        $conflicts = array_values(array_unique($conflicts));

        // Unprepared jobs alert
        $unpreparedJobs = $allScheduled
            ->filter(static fn (Job $j): bool => $j->preparation_status !== 'Semua Siap')
            ->values();

        // Nearest upcoming jobs
        $upcomingJobs = Job::query()
            ->with(['client', 'crewAssignments.crewMember'])
            ->where('status', '!=', 'Dibatalkan')
            ->where('status', '!=', 'Selesai')
            ->whereDate('job_date', '>=', '2026-12-01')
            ->when($user->isStaff(), static fn ($q) => $q->whereHas('crewAssignments.crewMember', static fn ($cq) => $cq->where('user_id', $user->id)))
            ->orderBy('job_date')
            ->limit(5)
            ->get();

        $clients = Client::query()->orderBy('name')->get();
        $crewMembers = CrewMember::query()->where('is_active', true)->orderBy('name')->get();

        return view('schedules.index', [
            'viewMode' => $viewMode,
            'anchor' => $anchor,
            'rangeStart' => $rangeStart,
            'rangeEnd' => $rangeEnd,
            'jobs' => $jobs,
            'conflicts' => $conflicts,
            'unpreparedJobs' => $unpreparedJobs,
            'upcomingJobs' => $upcomingJobs,
            'clients' => $clients,
            'crewMembers' => $crewMembers,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $request->user()->hasPermission('jobs.manage')) {
            abort(403, 'Hanya Admin atau Manager yang dapat menjadwalkan pekerjaan.');
        }

        $validated = $request->validate([
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'client_name' => ['required_without:client_id', 'nullable', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'job_type' => ['required', Rule::in(Job::TYPES)],
            'job_date' => ['required', 'date'],
            'start_time' => ['nullable', 'string'],
            'end_time' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:255'],
            'crew_member_ids' => ['nullable', 'array'],
            'crew_member_ids.*' => ['integer', 'exists:crew_members,id'],
            'preparation_status' => ['required', Rule::in(Job::PREPARATION_STATUSES)],
            'editing_notes' => ['nullable', 'string'],
            'needs_detail' => ['nullable', 'string'],
        ]);

        $job = DB::transaction(function () use ($validated, $request): Job {
            if (! empty($validated['client_id'])) {
                $client = Client::query()->findOrFail($validated['client_id']);
            } else {
                $clientName = trim((string) $validated['client_name']);
                $client = Client::query()->whereRaw('LOWER(name) = ?', [strtolower($clientName)])->first();
                if (! $client) {
                    $seq = (int) Client::withTrashed()->max('id') + 1;
                    $client = Client::query()->create([
                        'client_code' => 'CL-'.now()->format('ym').'-'.str_pad((string) $seq, 3, '0', STR_PAD_LEFT),
                        'name' => $clientName,
                        'city' => $validated['city'] ?? null,
                    ]);
                }
            }

            $jobSeq = (int) Job::withTrashed()->max('id') + 1;
            $dateCode = Carbon::parse($validated['job_date'])->format('ym');
            $job = Job::query()->create([
                'job_code' => 'VT-'.$dateCode.'-'.str_pad((string) $jobSeq, 3, '0', STR_PAD_LEFT),
                'client_id' => $client->id,
                'title' => $validated['title'],
                'job_type' => $validated['job_type'],
                'job_date' => $validated['job_date'],
                'start_time' => $validated['start_time'] ?? '08:00',
                'end_time' => $validated['end_time'] ?? '17:00',
                'city' => $validated['city'] ?? null,
                'location' => $validated['location'] ?? (! empty($validated['city']) ? 'Venue '.$validated['city'] : null),
                'needs_detail' => $validated['needs_detail'] ?? 'Dokumentasi & koordinasi tim.',
                'transaction_amount' => 0,
                'status' => 'Terjadwal',
                'preparation_status' => $validated['preparation_status'],
                'editing_notes' => $validated['editing_notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            JobStatusHistory::query()->create([
                'job_id' => $job->id,
                'user_id' => $request->user()->id,
                'from_status' => null,
                'to_status' => 'Terjadwal',
                'notes' => 'Dijadwalkan melalui kalender pekerjaan',
            ]);

            foreach ($validated['crew_member_ids'] ?? [] as $crewId) {
                $crew = CrewMember::query()->find($crewId);
                if ($crew) {
                    JobCrew::query()->create([
                        'job_id' => $job->id,
                        'crew_member_id' => $crew->id,
                        'position' => $crew->default_position,
                        'fee' => 0,
                        'assigned_date' => $job->job_date->toDateString(),
                        'payment_status' => 'Belum Dibayar',
                    ]);
                }
            }

            $this->activityLogService->log('job_scheduled', 'Jadwal Pekerjaan', "Jadwal baru: {$job->title}", $job);

            return $job;
        });

        return back()->with('success', "Jadwal pekerjaan {$job->title} berhasil disimpan.");
    }

    public function show(Job $job): JsonResponse
    {
        $job->load(['client', 'crewAssignments.crewMember']);

        return response()->json([
            'id' => $job->id,
            'job_code' => $job->job_code,
            'title' => $job->title,
            'client_name' => $job->client?->name ?? '-',
            'job_type' => $job->job_type,
            'job_date' => $job->job_date->format('Y-m-d'),
            'time_range' => ($job->start_time ? substr($job->start_time, 0, 5) : '08:00').' – '.($job->end_time ? substr($job->end_time, 0, 5) : '17:00').' WIB',
            'city' => $job->city ?? '-',
            'location' => $job->location ?? '-',
            'crew' => $job->crewNamesSummary(),
            'status' => $job->status,
            'preparation_status' => $job->preparation_status,
            'needs_detail' => $job->needs_detail ?? 'Dokumentasi & koordinasi tim.',
            'editing_notes' => $job->editing_notes,
        ]);
    }
}
