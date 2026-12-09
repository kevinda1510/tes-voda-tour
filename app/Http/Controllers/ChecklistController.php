<?php

namespace App\Http\Controllers;

use App\Models\DailyChecklist;
use App\Models\Role;
use App\Models\RoutineTask;
use App\Models\User;
use App\Services\ActivityLogService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ChecklistController extends Controller
{
    public function __construct(private readonly ActivityLogService $activityLogService) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $weekStartInput = (string) $request->query('week_start', '2026-11-30');

        try {
            $weekStart = Carbon::parse($weekStartInput)->startOfWeek(Carbon::MONDAY);
        } catch (\Throwable) {
            $weekStart = Carbon::parse('2026-11-30')->startOfWeek(Carbon::MONDAY);
        }

        $days = [];
        $dayShortNames = [1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'];
        $monthShort = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];

        for ($i = 0; $i < 7; $i++) {
            $d = $weekStart->copy()->addDays($i);
            $days[] = [
                'date' => $d->toDateString(),
                'day_label' => $dayShortNames[$d->dayOfWeekIso],
                'date_label' => $d->format('d').' '.$monthShort[$d->month],
                'is_today' => $d->toDateString() === now()->toDateString(),
            ];
        }

        $selectedDate = (string) $request->query('date', now()->toDateString());
        $routinesQuery = RoutineTask::query()
            ->with('user')
            ->where('is_active', true)
            ->orderBy('user_id')
            ->orderBy('due_time');

        if ($user->isStaff()) {
            $routinesQuery->where('user_id', $user->id);
        }

        $routines = $routinesQuery->get();

        // Load historical checklist entries for the visible week + selected date (never overwrite past records!)
        $weekEnd = $weekStart->copy()->addDays(6)->toDateString();
        $entries = DailyChecklist::query()
            ->whereIn('routine_task_id', $routines->pluck('id'))
            ->where(static function ($q) use ($weekStart, $weekEnd, $selectedDate): void {
                $q->whereBetween('checklist_date', [$weekStart->toDateString(), $weekEnd])
                    ->orWhereDate('checklist_date', $selectedDate);
            })
            ->get();

        $entryMap = [];
        foreach ($entries as $entry) {
            $key = $entry->routine_task_id.'|'.$entry->checklist_date->toDateString();
            $entryMap[$key] = $entry;
        }

        // Compute progress on selectedDate: (Completed / Total) * 100%
        $activeRoutines = $routines->filter(static fn (RoutineTask $routine): bool => $routine->isActiveOn($selectedDate))->values();
        $totalToday = $activeRoutines->count();
        $completedToday = 0;
        $memberProgress = [];

        foreach ($activeRoutines as $routine) {
            $uid = $routine->user_id;
            if (! isset($memberProgress[$uid])) {
                $memberProgress[$uid] = [
                    'user_id' => $uid,
                    'name' => $routine->user?->name ?? 'Anggota',
                    'total' => 0,
                    'done' => 0,
                    'percent' => 0,
                ];
            }
            $memberProgress[$uid]['total']++;
            $entry = $entryMap[$routine->id.'|'.$selectedDate] ?? null;
            if ($entry && $entry->is_completed) {
                $completedToday++;
                $memberProgress[$uid]['done']++;
            }
        }

        foreach ($memberProgress as &$mp) {
            $mp['percent'] = $mp['total'] > 0 ? (int) round(($mp['done'] / $mp['total']) * 100) : 0;
        }
        unset($mp);

        $overallPercent = $totalToday > 0 ? (int) round(($completedToday / $totalToday) * 100) : 0;
        $teamUsers = User::query()
            ->where('is_active', true)
            ->whereHas('role', static fn ($query) => $query->where('slug', 'staff'))
            ->orderBy('name')
            ->get();

        return view('checklists.index', [
            'weekStart' => $weekStart,
            'weekEnd' => $weekStart->copy()->addDays(6),
            'days' => $days,
            'selectedDate' => $selectedDate,
            'routines' => $routines,
            'entryMap' => $entryMap,
            'overallPercent' => $overallPercent,
            'totalToday' => $totalToday,
            'completedToday' => $completedToday,
            'distinctRoutineTypes' => $routines->pluck('name')->unique()->count(),
            'memberProgress' => array_values($memberProgress),
            'teamUsers' => $teamUsers,
        ]);
    }

    public function storeRoutine(Request $request): RedirectResponse
    {
        if (! $request->user()->hasPermission('checklists.manage')) {
            abort(403, 'Hanya Owner yang dapat menambah tugas rutin.');
        }

        $staffRoleId = Role::query()->where('slug', 'staff')->value('id');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role_id', $staffRoleId)
                    ->where('is_active', true),
            ],
            'due_time' => ['required', 'string', 'max:30'],
            'active_days' => ['required', 'array', 'min:1'],
            'active_days.*' => ['required', Rule::in(RoutineTask::ACTIVE_DAYS)],
            'frequency' => ['nullable', 'string', 'max:40'],
        ], [
            'user_id.exists' => 'PIC harus merupakan karyawan aktif.',
        ]);

        $routine = RoutineTask::query()->create([
            'name' => $validated['name'],
            'user_id' => $validated['user_id'],
            'due_time' => $validated['due_time'],
            'active_days' => implode(', ', $validated['active_days']),
            'frequency' => $validated['frequency'] ?? 'Harian',
            'is_active' => true,
        ]);

        $this->activityLogService->log(
            'routine_created',
            'Checklist Harian',
            "Rutinitas baru ditambahkan: {$routine->name}",
            $routine
        );

        return back()->with('success', 'Tugas rutin berhasil ditambahkan.');
    }

    public function toggle(Request $request): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $validated = $request->validate([
            'routine_task_id' => [
                'required',
                'integer',
                Rule::exists('routine_tasks', 'id')->where('is_active', true),
            ],
            'checklist_date' => ['required', 'date'],
        ]);

        if (! $user->isStaff()) {
            abort(403, 'Hanya karyawan yang dapat mencentang checklist.');
        }

        $routine = RoutineTask::query()->findOrFail($validated['routine_task_id']);
        if ((int) $routine->user_id !== (int) $user->id) {
            abort(403, 'Anda hanya dapat mencentang checklist milik Anda sendiri.');
        }

        $dateStr = Carbon::parse($validated['checklist_date'])->toDateString();
        if ($dateStr > now()->toDateString()) {
            abort(422, 'Checklist hanya dapat diisi untuk hari ini atau hari sebelumnya.');
        }
        if (! $routine->isActiveOn($dateStr)) {
            abort(422, 'Tugas rutin tidak aktif pada tanggal yang dipilih.');
        }
        $entry = DailyChecklist::query()->firstOrNew([
            'routine_task_id' => $routine->id,
            'user_id' => $routine->user_id,
            'checklist_date' => $dateStr,
        ]);

        $nextState = ! (bool) $entry->is_completed;
        $entry->is_completed = $nextState;
        $entry->completed_at = $nextState ? now() : null;
        $entry->save();

        // Recalculate progress for that date
        $routines = RoutineTask::query()
            ->where('is_active', true)
            ->get()
            ->filter(static fn (RoutineTask $routine): bool => $routine->isActiveOn($dateStr))
            ->values();
        $completedEntries = DailyChecklist::query()
            ->whereDate('checklist_date', $dateStr)
            ->where('is_completed', true)
            ->pluck('routine_task_id')
            ->flip();

        $total = $routines->count();
        $done = $routines->filter(static fn (RoutineTask $r): bool => isset($completedEntries[$r->id]))->count();
        $overallPercent = $total > 0 ? (int) round(($done / $total) * 100) : 0;

        $memberTotals = [];
        foreach ($routines->groupBy('user_id') as $uid => $userRoutines) {
            $uDone = $userRoutines->filter(static fn (RoutineTask $r): bool => isset($completedEntries[$r->id]))->count();
            $uTotal = $userRoutines->count();
            $memberTotals[(int) $uid] = $uTotal > 0 ? (int) round(($uDone / $uTotal) * 100) : 0;
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'is_completed' => $nextState,
                'completed_at' => $entry->completed_at?->format('H:i'),
                'overall_percent' => $overallPercent,
                'member_percents' => $memberTotals,
            ]);
        }

        return back()->with('success', 'Checklist diperbarui.');
    }

    public function destroyRoutine(Request $request, RoutineTask $routine): RedirectResponse
    {
        if (! $request->user()->hasPermission('checklists.manage')) {
            abort(403, 'Hanya Owner yang dapat menghapus rutinitas.');
        }

        $name = $routine->name;
        $routine->delete();

        $this->activityLogService->log('routine_deleted', 'Checklist Harian', "Rutinitas dihapus: {$name}", $routine);

        return back()->with('success', 'Rutinitas berhasil dihapus.');
    }
}
