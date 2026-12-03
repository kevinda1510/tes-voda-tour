<?php

namespace App\Http\Controllers;

use App\Models\Job;
use App\Models\Task;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function __construct(private readonly ActivityLogService $activityLogService)
    {
    }

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $tab = (string) $request->query('tab', $user->isStaff() ? 'mine' : 'all');
        $viewMode = (string) $request->query('view', 'table');
        $search = trim((string) $request->query('search', ''));
        $picId = $request->query('pic_id');
        $status = $request->query('status');
        $priority = $request->query('priority');
        $dueDate = $request->query('due_date');

        $baseQuery = Task::query()->with(['assignees', 'job']);
        if ($user->isStaff()) {
            $baseQuery->whereHas('assignees', static fn ($q) => $q->where('users.id', $user->id));
        }

        $allForStats = (clone $baseQuery)->where('is_archived', false)->get();
        $stats = [
            'total' => $allForStats->count(),
            'in_progress' => $allForStats->where('status', 'Sedang Dikerjakan')->count(),
            'done' => $allForStats->where('status', 'Selesai')->count(),
            'done_rate' => $allForStats->count() > 0 ? (int) round(($allForStats->where('status', 'Selesai')->count() / $allForStats->count()) * 100) : 0,
            'overdue' => $allForStats->filter(static fn (Task $t): bool => $t->isOverdue())->count(),
        ];

        $query = clone $baseQuery;
        if ($tab === 'archived') {
            $query->where('is_archived', true);
        } else {
            $query->where('is_archived', false);
            if ($tab === 'mine') {
                $query->whereHas('assignees', static fn ($q) => $q->where('users.id', $user->id));
            }
        }

        if ($search !== '') {
            $query->where(static function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('task_code', 'like', "%{$search}%");
            });
        }
        if (! empty($picId)) {
            $query->whereHas('assignees', static fn ($q) => $q->where('users.id', $picId));
        }
        if (! empty($status)) {
            $query->where('status', $status);
        }
        if (! empty($priority)) {
            $query->where('priority', $priority);
        }
        if (! empty($dueDate)) {
            $query->whereDate('due_date', $dueDate);
        }

        $tasks = $query->orderByRaw("CASE status WHEN 'Sedang Dikerjakan' THEN 1 WHEN 'Belum Dikerjakan' THEN 2 WHEN 'Ditunda' THEN 3 ELSE 4 END")
            ->orderBy('due_date')
            ->get();

        $teamMembers = User::query()
            ->with(['assignedTasks' => static fn ($q) => $q->where('is_archived', false)])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $jobs = Job::query()->with('client')->where('status', '!=', 'Dibatalkan')->orderByDesc('job_date')->get();

        return view('tasks.index', [
            'tasks' => $tasks,
            'stats' => $stats,
            'tab' => $tab,
            'viewMode' => $viewMode,
            'teamMembers' => $teamMembers,
            'jobs' => $jobs,
            'filters' => [
                'search' => $search,
                'pic_id' => $picId,
                'status' => $status,
                'priority' => $priority,
                'due_date' => $dueDate,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (! $user->hasPermission('tasks.manage')) {
            abort(403, 'Hanya Admin atau Manager yang dapat membuat tugas.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'pic_ids' => ['required', 'array', 'min:1'],
            'pic_ids.*' => ['integer', 'exists:users,id'],
            'job_id' => ['nullable', 'integer', 'exists:jobs,id'],
            'priority' => ['required', Rule::in(Task::PRIORITIES)],
            'status' => ['required', Rule::in(Task::STATUSES)],
            'progress_percent' => ['required', 'integer', 'min:0', 'max:100'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($validated, $user): void {
            $nextSeq = (int) Task::withTrashed()->max('id') + 1;
            $status = $validated['status'];
            $progress = $status === 'Selesai' ? 100 : (int) $validated['progress_percent'];

            $task = Task::query()->create([
                'task_code' => 'TSK-'.str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT),
                'job_id' => $validated['job_id'] ?? null,
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'priority' => $validated['priority'],
                'status' => $status,
                'progress_percent' => $progress,
                'due_date' => $validated['due_date'] ?? null,
                'completed_at' => $status === 'Selesai' ? now() : null,
                'notes' => $validated['notes'] ?? null,
                'created_by' => $user->id,
            ]);

            $sync = [];
            foreach ($validated['pic_ids'] as $idx => $picId) {
                $sync[(int) $picId] = ['is_primary' => $idx === 0];
            }
            $task->assignees()->sync($sync);

            $this->activityLogService->log(
                'task_created',
                'Tugas Harian',
                "Tugas baru dibuat: {$task->title}",
                $task
            );
        });

        return back()->with('success', 'Tugas harian berhasil ditambahkan.');
    }

    public function update(Request $request, Task $task): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $isAssigned = $task->assignees()->where('users.id', $user->id)->exists();

        if (! $user->hasPermission('tasks.manage') && ! $isAssigned) {
            abort(403, 'Anda tidak berhak mengubah tugas ini.');
        }

        if ($user->hasPermission('tasks.manage')) {
            $validated = $request->validate([
                'title' => ['required', 'string', 'max:255'],
                'description' => ['nullable', 'string'],
                'pic_ids' => ['required', 'array', 'min:1'],
                'pic_ids.*' => ['integer', 'exists:users,id'],
                'priority' => ['required', Rule::in(Task::PRIORITIES)],
                'status' => ['required', Rule::in(Task::STATUSES)],
                'progress_percent' => ['required', 'integer', 'min:0', 'max:100'],
                'due_date' => ['nullable', 'date'],
                'notes' => ['nullable', 'string'],
                'is_archived' => ['nullable', 'boolean'],
            ]);

            $oldStatus = $task->status;
            $newStatus = $validated['status'];
            $progress = $newStatus === 'Selesai' ? 100 : (int) $validated['progress_percent'];

            $task->update([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'priority' => $validated['priority'],
                'status' => $newStatus,
                'progress_percent' => $progress,
                'due_date' => $validated['due_date'] ?? null,
                'completed_at' => $newStatus === 'Selesai' ? ($task->completed_at ?? now()) : null,
                'notes' => $validated['notes'] ?? null,
                'is_archived' => (bool) ($validated['is_archived'] ?? $task->is_archived),
            ]);

            $sync = [];
            foreach ($validated['pic_ids'] as $idx => $picId) {
                $sync[(int) $picId] = ['is_primary' => $idx === 0];
            }
            $task->assignees()->sync($sync);

            $this->activityLogService->log(
                'task_updated',
                'Tugas Harian',
                "Tugas diperbarui: {$task->title} ({$oldStatus} → {$newStatus})",
                $task,
                ['status' => $oldStatus],
                ['status' => $newStatus]
            );
        } else {
            // Staff may only update status, progress, and notes on assigned tasks
            $validated = $request->validate([
                'status' => ['required', Rule::in(Task::STATUSES)],
                'progress_percent' => ['required', 'integer', 'min:0', 'max:100'],
                'notes' => ['nullable', 'string'],
            ]);

            $oldStatus = $task->status;
            $newStatus = $validated['status'];
            $progress = $newStatus === 'Selesai' ? 100 : (int) $validated['progress_percent'];

            $task->update([
                'status' => $newStatus,
                'progress_percent' => $progress,
                'completed_at' => $newStatus === 'Selesai' ? ($task->completed_at ?? now()) : null,
                'notes' => $validated['notes'] ?? $task->notes,
            ]);

            $this->activityLogService->log(
                'task_status_updated',
                'Tugas Harian',
                "{$user->name} memperbarui status tugas {$task->title}: {$oldStatus} → {$newStatus}",
                $task,
                ['status' => $oldStatus],
                ['status' => $newStatus]
            );
        }

        return back()->with('success', 'Tugas berhasil diperbarui.');
    }

    public function updateStatus(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $isAssigned = $task->assignees()->where('users.id', $user->id)->exists();

        if (! $user->hasPermission('tasks.manage') && ! $isAssigned) {
            abort(403, 'Anda tidak berhak mengubah status tugas ini.');
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(Task::STATUSES)],
            'progress_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        $oldStatus = $task->status;
        $newStatus = $validated['status'];
        $progress = $newStatus === 'Selesai'
            ? 100
            : ($validated['progress_percent'] ?? ($newStatus === 'Belum Dikerjakan' ? 0 : max(25, $task->progress_percent)));

        $task->update([
            'status' => $newStatus,
            'progress_percent' => $progress,
            'completed_at' => $newStatus === 'Selesai' ? ($task->completed_at ?? now()) : null,
        ]);

        $this->activityLogService->log(
            'task_status_updated',
            'Tugas Harian',
            "Status tugas {$task->title} berubah: {$oldStatus} → {$newStatus}",
            $task,
            ['status' => $oldStatus],
            ['status' => $newStatus]
        );

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'task' => $task->fresh(),
            ]);
        }

        return back()->with('success', 'Status tugas diperbarui.');
    }

    public function destroy(Request $request, Task $task): RedirectResponse
    {
        if (! $request->user()->hasPermission('tasks.manage')) {
            abort(403, 'Hanya Admin atau Manager yang dapat menghapus tugas.');
        }

        $title = $task->title;
        $task->delete();

        $this->activityLogService->log(
            'task_deleted',
            'Tugas Harian',
            "Tugas dihapus: {$title}",
            $task
        );

        return back()->with('success', 'Tugas berhasil dihapus.');
    }
}
