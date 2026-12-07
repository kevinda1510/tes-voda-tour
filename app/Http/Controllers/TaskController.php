<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\TaskCompletionNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function __construct(
        private readonly ActivityLogService $activityLogService,
        private readonly TaskCompletionNotificationService $taskCompletionNotificationService
    ) {}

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
            $baseQuery->whereHas('assignees', static fn ($q) => $q
                ->where('users.id', $user->id)
                ->where('task_assignments.is_primary', true));
        }

        $allForStats = (clone $baseQuery)->where('is_archived', false)->get();
        $stats = [
            'total' => $allForStats->count(),
            'in_progress' => $allForStats->where('status', 'Sedang Diproses')->count(),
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
                $query->whereHas('assignees', static fn ($q) => $q
                    ->where('users.id', $user->id)
                    ->where('task_assignments.is_primary', true));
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

        $tasks = $query->orderByRaw("CASE status WHEN 'Belum Diproses' THEN 1 WHEN 'Sedang Diproses' THEN 2 ELSE 3 END")
            ->orderBy('due_date')
            ->get();

        $teamMembers = $user->isStaff()
            ? collect()
            : User::query()
                ->with(['assignedTasks' => static fn ($q) => $q->where('is_archived', false)])
                ->where('is_active', true)
                ->whereHas('role', static fn ($query) => $query->where('slug', 'staff'))
                ->orderBy('name')
                ->get();

        return view('tasks.index', [
            'tasks' => $tasks,
            'stats' => $stats,
            'tab' => $tab,
            'viewMode' => $viewMode,
            'isStaff' => $user->isStaff(),
            'teamMembers' => $teamMembers,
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
        if (! $user->isAdmin()) {
            abort(403, 'Hanya Owner yang dapat membuat tugas.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'pic_id' => ['required', 'integer', 'exists:users,id'],
            'due_date' => ['nullable', 'date'],
        ]);
        $assignee = $this->activeStaff((int) $validated['pic_id']);

        DB::transaction(function () use ($validated, $user, $assignee): void {
            $nextSeq = (int) Task::withTrashed()->max('id') + 1;

            $task = Task::query()->create([
                'task_code' => 'TSK-'.str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT),
                'job_id' => null,
                'title' => $validated['title'],
                'description' => null,
                'priority' => 'Sedang',
                'status' => 'Belum Diproses',
                'progress_percent' => 0,
                'due_date' => $validated['due_date'] ?? null,
                'completed_at' => null,
                'accepted_at' => null,
                'notes' => null,
                'created_by' => $user->id,
            ]);

            $task->assignees()->sync([
                $assignee->id => ['is_primary' => true],
            ]);

            $this->activityLogService->log(
                'task_created',
                'Tugas Request',
                "Request tugas dikirim ke {$assignee->name}: {$task->title}",
                $task
            );
        });

        return back()->with('success', 'Tugas request berhasil dikirim ke karyawan.');
    }

    public function accept(Request $request, Task $task): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $isAssigned = $task->assignees()
            ->where('users.id', $user->id)
            ->wherePivot('is_primary', true)
            ->exists();

        if (! $user->isStaff() || ! $isAssigned || $task->is_archived) {
            abort(403, 'Hanya karyawan yang ditugaskan yang dapat menerima request ini.');
        }

        if ($task->accepted_at !== null) {
            return back()->with('info', 'Tugas request ini sudah diterima.');
        }

        $acceptedAt = now();
        $updated = Task::query()
            ->whereKey($task->getKey())
            ->whereNull('accepted_at')
            ->update([
                'accepted_at' => $acceptedAt,
                'updated_at' => $acceptedAt,
            ]);

        if ($updated === 0) {
            return back()->with('info', 'Tugas request ini sudah diterima.');
        }

        $this->activityLogService->log(
            'task_accepted',
            'Tugas Request',
            "{$user->name} menerima tugas: {$task->title}",
            $task
        );

        return back()->with('success', 'Tugas request berhasil diterima.');
    }

    public function update(Request $request, Task $task): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->isAdmin()) {
            abort(403, 'Hanya Owner yang dapat mengubah detail tugas.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'pic_id' => ['required', 'integer', 'exists:users,id'],
            'priority' => ['required', Rule::in(Task::PRIORITIES)],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);
        $assignee = $this->activeStaff((int) $validated['pic_id']);
        $currentAssignees = $task->assignees;
        $currentPrimaryId = $currentAssignees->firstWhere('pivot.is_primary', true)?->id
            ?? $currentAssignees->first()?->id;
        $assigneeChanged = (int) $currentPrimaryId !== $assignee->id;
        $oldStatus = $task->status;

        DB::transaction(function () use ($task, $validated, $assignee, $assigneeChanged, $oldStatus, $currentPrimaryId): void {
            $task->update([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'priority' => $validated['priority'],
                'due_date' => $validated['due_date'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            if ($assigneeChanged) {
                $task->update([
                    'status' => 'Belum Diproses',
                    'progress_percent' => 0,
                    'completed_at' => null,
                    'accepted_at' => null,
                ]);
            }

            $task->assignees()->sync([
                $assignee->id => ['is_primary' => true],
            ]);

            $this->activityLogService->log(
                'task_updated',
                'Tugas Request',
                "Detail tugas diperbarui: {$task->title}",
                $task,
                ['status' => $oldStatus, 'pic_id' => $currentPrimaryId],
                ['status' => $task->status, 'pic_id' => $assignee->id]
            );
        });

        return back()->with('success', 'Detail tugas request berhasil diperbarui.');
    }

    public function updateStatus(Request $request, Task $task): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $isAssigned = $task->assignees()
            ->where('users.id', $user->id)
            ->wherePivot('is_primary', true)
            ->exists();

        if (! $user->isStaff() || ! $isAssigned || $task->accepted_at === null || $task->is_archived) {
            abort(403, 'Anda tidak berhak mengubah status tugas ini.');
        }

        $validated = $request->validate([
            'status' => ['required', Rule::in(Task::STATUSES)],
        ]);

        $notificationError = null;
        $completedTransition = false;
        $task = DB::transaction(function () use ($task, $user, $validated, &$notificationError, &$completedTransition): Task {
            $task = Task::query()->lockForUpdate()->findOrFail($task->id);
            $isAssigned = $task->assignees()
                ->whereKey($user->id)
                ->wherePivot('is_primary', true)
                ->exists();

            if (! $user->isStaff() || ! $isAssigned || $task->accepted_at === null || $task->is_archived) {
                abort(403, 'Anda tidak berhak mengubah status tugas ini.');
            }

            $oldStatus = $task->status;
            $newStatus = $validated['status'];
            $progress = match ($newStatus) {
                'Belum Diproses' => 0,
                'Selesai' => 100,
                default => max(25, $task->progress_percent),
            };

            $task->update([
                'status' => $newStatus,
                'progress_percent' => $progress,
                'completed_at' => $newStatus === 'Selesai' ? ($task->completed_at ?? now()) : null,
            ]);

            $completedTransition = $oldStatus !== 'Selesai' && $newStatus === 'Selesai';
            if ($completedTransition) {
                $notificationError = $this->taskCompletionNotificationService
                    ->queueIfEligible($task, $user, $oldStatus);
            }

            $this->activityLogService->log(
                'task_status_updated',
                'Tugas Request',
                "Status tugas {$task->title} berubah: {$oldStatus} → {$newStatus}",
                $task,
                ['status' => $oldStatus],
                ['status' => $newStatus]
            );

            return $task;
        });

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'task' => $task->fresh(),
                'whatsapp_notification' => $completedTransition
                    ? ($notificationError === null ? 'queued' : 'not_queued')
                    : null,
                'notification_error' => $notificationError,
            ]);
        }

        if ($completedTransition && $notificationError !== null) {
            return back()
                ->with('success', 'Status tugas diperbarui.')
                ->with('warning', $notificationError);
        }

        if ($completedTransition) {
            return back()->with('success', 'Status diperbarui. Laporan WhatsApp masuk antrean pengiriman otomatis.');
        }

        return back()->with('success', 'Status tugas diperbarui.');
    }

    public function destroy(Request $request, Task $task): RedirectResponse
    {
        if (! $request->user()->isAdmin()) {
            abort(403, 'Hanya Owner yang dapat menghapus tugas.');
        }

        $title = $task->title;
        $task->delete();

        $this->activityLogService->log(
            'task_deleted',
            'Tugas Request',
            "Tugas dihapus: {$title}",
            $task
        );

        return back()->with('success', 'Tugas berhasil dihapus.');
    }

    private function activeStaff(int $userId): User
    {
        $assignee = User::query()
            ->with('role')
            ->whereKey($userId)
            ->where('is_active', true)
            ->first();

        if (! $assignee || ! $assignee->isStaff()) {
            throw ValidationException::withMessages([
                'pic_id' => 'Pilih karyawan aktif sebagai penerima tugas.',
            ]);
        }

        return $assignee;
    }
}
