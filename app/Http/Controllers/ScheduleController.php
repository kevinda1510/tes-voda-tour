<?php

namespace App\Http\Controllers;

use App\Models\Job;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScheduleController extends Controller
{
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
            ->filter(static fn (Job $j): bool => $j->preparation_status === 'Belum Ploting Kru')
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

        return view('schedules.index', [
            'viewMode' => $viewMode,
            'anchor' => $anchor,
            'rangeStart' => $rangeStart,
            'rangeEnd' => $rangeEnd,
            'jobs' => $jobs,
            'conflicts' => $conflicts,
            'unpreparedJobs' => $unpreparedJobs,
            'upcomingJobs' => $upcomingJobs,
        ]);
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
