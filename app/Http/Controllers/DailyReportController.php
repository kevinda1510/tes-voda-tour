<?php

namespace App\Http\Controllers;

use App\Models\DailyReport;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\ReportExportService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DailyReportController extends Controller
{
    public function __construct(
        private readonly ActivityLogService $activityLogService,
        private readonly ReportExportService $reportExportService
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $canViewAll = $user->hasPermission('reports.view_all');

        $teamUsers = User::query()
            ->where('is_active', true)
            ->whereHas('role', static fn ($query) => $query->where('slug', 'staff'))
            ->orderBy('name')
            ->get();
        $requestedUserId = $request->query('user_id');
        $selectedTeamUser = $canViewAll && is_numeric($requestedUserId)
            ? $teamUsers->firstWhere('id', (int) $requestedUserId)
            : null;
        $selectedUserId = $canViewAll ? $selectedTeamUser?->id : $user->id;
        $taskType = $request->query('task_type');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');

        $query = DailyReport::query()->with(['user', 'task']);
        if ($canViewAll) {
            $query->whereIn('user_id', $selectedUserId ? [(int) $selectedUserId] : []);
        } else {
            $query->where('user_id', $user->id);
        }

        if (! empty($taskType)) {
            $query->where('task_type', $taskType);
        }
        if (! empty($startDate)) {
            $query->whereDate('report_date', '>=', $startDate);
        }
        if (! empty($endDate)) {
            $query->whereDate('report_date', '<=', $endDate);
        }

        $reports = $query->orderByDesc('report_date')->orderByDesc('id')->get();

        // 7-day chart ending at 2026-12-03 (or latest report date)
        $anchor = Carbon::parse('2026-12-03');
        $sevenDays = [];
        $monthShort = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
        for ($i = 6; $i >= 0; $i--) {
            $d = $anchor->copy()->subDays($i);
            $countQuery = DailyReport::query()->whereDate('report_date', $d->toDateString());
            if ($canViewAll) {
                $countQuery->whereIn('user_id', $selectedUserId ? [(int) $selectedUserId] : []);
            } else {
                $countQuery->where('user_id', $user->id);
            }
            $sevenDays[] = [
                'date' => $d->toDateString(),
                'label' => $d->format('d').' '.$monthShort[$d->month],
                'count' => $countQuery->count(),
                'is_today' => $i === 0,
            ];
        }

        $totalReports = $reports->count();
        $rutinanCount = $reports->where('task_type', 'Rutinan')->count();
        $byRequestCount = $reports->where('task_type', 'By Request')->count();
        $onTimeRate = $totalReports > 0
            ? (int) round(($reports->where('is_on_time', true)->count() / $totalReports) * 100)
            : 100;

        $tasks = Task::query()
            ->when($user->isStaff(), static fn ($q) => $q->whereHas('assignees', static fn ($aq) => $aq
                ->where('users.id', $user->id)
                ->where('task_assignments.is_primary', true)))
            ->orderByDesc('id')
            ->get();

        $selectedMemberName = $canViewAll
            ? ($selectedTeamUser?->name ?? 'PILIH KARYAWAN DULU')
            : $user->name;

        return view('daily-reports.index', [
            'reports' => $reports,
            'sevenDays' => $sevenDays,
            'totalReports' => $totalReports,
            'rutinanCount' => $rutinanCount,
            'byRequestCount' => $byRequestCount,
            'onTimeRate' => $onTimeRate,
            'workingDaysCount' => $reports->pluck('report_date')->map(static fn ($d): string => $d->toDateString())->unique()->count(),
            'teamUsers' => $teamUsers,
            'tasks' => $tasks,
            'canViewAll' => $canViewAll,
            'selectedMemberName' => strtoupper($selectedMemberName),
            'filters' => [
                'user_id' => $selectedUserId,
                'task_type' => $taskType,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->isStaff(), 403, 'Hanya karyawan yang dapat mengisi laporan harian.');

        $validated = $request->validate([
            'task_id' => ['nullable', 'integer', 'exists:tasks,id'],
            'report_date' => ['required', 'date'],
            'task_type' => ['required', Rule::in(DailyReport::TYPES)],
            'description' => ['required', 'string'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        if ($user->isStaff() && ! empty($validated['task_id'])) {
            $isPrimaryAssignee = Task::query()
                ->whereKey($validated['task_id'])
                ->whereHas('assignees', static fn ($query) => $query
                    ->where('users.id', $user->id)
                    ->where('task_assignments.is_primary', true))
                ->exists();

            if (! $isPrimaryAssignee) {
                abort(403, 'Anda hanya dapat melaporkan tugas yang ditugaskan kepada Anda.');
            }
        }

        $isOnTime = empty($validated['due_date']) || Carbon::parse($validated['report_date'])->lte(Carbon::parse($validated['due_date']));

        $report = DailyReport::query()->create([
            'user_id' => $user->id,
            'task_id' => $validated['task_id'] ?? null,
            'report_date' => $validated['report_date'],
            'task_type' => $validated['task_type'],
            'description' => $validated['description'],
            'due_date' => $validated['due_date'] ?? $validated['report_date'],
            'is_on_time' => $isOnTime,
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->activityLogService->log('daily_report_created', 'Laporan Harian', "Laporan harian dicatat: {$report->description}", $report);

        return back()->with('success', 'Laporan harian berhasil disimpan.');
    }

    public function update(Request $request, DailyReport $dailyReport): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $user->isStaff() || (int) $dailyReport->user_id !== (int) $user->id) {
            abort(403, 'Anda hanya dapat mengedit laporan milik Anda sendiri.');
        }

        $validated = $request->validate([
            'report_date' => ['required', 'date'],
            'task_type' => ['required', Rule::in(DailyReport::TYPES)],
            'description' => ['required', 'string'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $dailyReport->update([
            'report_date' => $validated['report_date'],
            'task_type' => $validated['task_type'],
            'description' => $validated['description'],
            'due_date' => $validated['due_date'] ?? $validated['report_date'],
            'is_on_time' => empty($validated['due_date']) || Carbon::parse($validated['report_date'])->lte(Carbon::parse($validated['due_date'])),
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->activityLogService->log('daily_report_updated', 'Laporan Harian', "Laporan harian diperbarui: {$dailyReport->description}", $dailyReport);

        return back()->with('success', 'Laporan harian berhasil diperbarui.');
    }

    public function destroy(Request $request, DailyReport $dailyReport): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $user->isStaff() || (int) $dailyReport->user_id !== (int) $user->id) {
            abort(403, 'Anda tidak berhak menghapus laporan ini.');
        }

        $dailyReport->delete();

        return back()->with('success', 'Laporan harian dihapus.');
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $filters = $this->scopedFilters($request);
        $dataset = $this->reportExportService->buildReportDataset('daily-reports', $filters);

        return $this->reportExportService->downloadExcel($dataset, 'laporan-harian-vodatrip.xlsx');
    }

    public function exportPdf(Request $request): Response
    {
        $filters = $this->scopedFilters($request);
        $dataset = $this->reportExportService->buildReportDataset('daily-reports', $filters);

        return $this->reportExportService->downloadPdf($dataset, 'laporan-harian-vodatrip.pdf');
    }

    /**
     * @return array<string, mixed>
     */
    private function scopedFilters(Request $request): array
    {
        /** @var User $user */
        $user = $request->user();
        if ($user->hasPermission('reports.view_all')) {
            $staffRoleId = Role::query()->where('slug', 'staff')->value('id');
            $validated = $request->validate([
                'user_id' => [
                    'required',
                    'integer',
                    Rule::exists('users', 'id')
                        ->where('role_id', $staffRoleId)
                        ->where('is_active', true),
                ],
            ]);
            $selectedUserId = (int) $validated['user_id'];
        } else {
            $selectedUserId = $user->id;
        }

        return [
            'user_id' => $selectedUserId,
            'task_type' => $request->query('task_type'),
            'start_date' => $request->query('start_date'),
            'end_date' => $request->query('end_date'),
        ];
    }
}
