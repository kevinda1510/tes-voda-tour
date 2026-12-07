<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AppNotification;
use App\Models\Client;
use App\Models\Job;
use App\Models\Lead;
use App\Models\LeadFollowup;
use App\Models\Task;
use App\Models\User;
use App\Services\FinanceService;
use App\Support\Format;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly FinanceService $financeService) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $period = (string) $request->query('period', '2026-11');
        $bounds = Format::resolvePeriod($period);
        $canViewFinance = $user->hasPermission('finance.view');

        $summary = $this->financeService->summarizePeriod($period);
        $monthlyTrend = $canViewFinance ? $this->financeService->getMonthlyTrend($period, 6) : [];
        $periodJobs = $this->financeService->getReportableJobs($period, false);

        // Job type distribution
        $jobTypeDistribution = $periodJobs
            ->groupBy('job_type')
            ->map(static fn ($group, string $type): array => [
                'type' => $type,
                'count' => $group->count(),
            ])
            ->sortByDesc('count')
            ->values();

        // Lead sources (from leads + clients in period or all)
        $leadSourceCounts = Client::query()
            ->selectRaw('COALESCE(lead_source, "Lainnya") as source, COUNT(*) as total')
            ->groupBy('source')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        // Team performance summary
        $teamPerformanceQuery = User::query()
            ->with(['assignedTasks' => static fn ($query) => $query
                ->when($user->isStaff(), static fn ($query) => $query->where('task_assignments.is_primary', true))])
            ->where('is_active', true);
        if ($user->isStaff()) {
            $teamPerformanceQuery->whereKey($user->id);
        }
        $teamPerformance = $teamPerformanceQuery->get()
            ->map(static function (User $member): array {
                $total = $member->assignedTasks->count();
                $done = $member->assignedTasks->where('status', 'Selesai')->count();

                return [
                    'name' => $member->name,
                    'total' => $total,
                    'done' => $done,
                    'rate' => $total > 0 ? (int) round(($done / $total) * 100) : 0,
                ];
            });

        // Upcoming jobs (ordered from Dec 2026 / today onwards)
        $upcomingJobsQuery = Job::query()
            ->with(['client', 'crewAssignments.crewMember'])
            ->where('status', '!=', 'Dibatalkan')
            ->where('status', '!=', 'Selesai')
            ->whereDate('job_date', '>=', '2026-12-01')
            ->orderBy('job_date');

        if ($user->isStaff()) {
            $upcomingJobsQuery->whereHas('crewAssignments.crewMember', static fn ($q) => $q->where('user_id', $user->id));
        }
        $upcomingJobs = $upcomingJobsQuery->limit(4)->get();

        // Follow-ups due today / pending
        $followupsToday = LeadFollowup::query()
            ->with(['lead', 'client', 'user'])
            ->where('board_column', '!=', 'Tindak lanjut selesai')
            ->orderBy('scheduled_at')
            ->limit(4)
            ->get();

        // Unpaid receivables & overdue tasks
        $unpaidJobs = $canViewFinance
            ? $periodJobs->filter(static fn (Job $j): bool => $j->remainingBalance() > 0)->take(4)->values()
            : collect();

        $overdueTasksQuery = Task::query()
            ->with('assignees')
            ->where('status', '!=', 'Selesai')
            ->where('is_archived', false)
            ->whereDate('due_date', '<', now()->toDateString())
            ->orderBy('due_date');
        if ($user->isStaff()) {
            $overdueTasksQuery->whereHas('assignees', static fn ($q) => $q
                ->where('users.id', $user->id)
                ->where('task_assignments.is_primary', true));
        }
        $overdueTasks = $overdueTasksQuery->limit(5)->get();

        $recentActivities = ActivityLog::query()
            ->with('user')
            ->latest('created_at')
            ->limit(6)
            ->get();

        $clients = Client::query()->orderBy('name')->get();
        $teamUsers = User::query()->where('is_active', true)->orderBy('name')->get();

        return view('dashboard.index', [
            'period' => $bounds['period'],
            'periodLabel' => $bounds['label'],
            'canViewFinance' => $canViewFinance,
            'summary' => $summary,
            'monthlyTrend' => $monthlyTrend,
            'jobTypeDistribution' => $jobTypeDistribution,
            'leadSourceCounts' => $leadSourceCounts,
            'teamPerformance' => $teamPerformance,
            'upcomingJobs' => $upcomingJobs,
            'followupsToday' => $followupsToday,
            'unpaidJobs' => $unpaidJobs,
            'overdueTasks' => $overdueTasks,
            'recentActivities' => $recentActivities,
            'clients' => $clients,
            'teamUsers' => $teamUsers,
        ]);
    }

    public function globalSearch(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        /** @var User $user */
        $user = $request->user();
        $results = [];

        if ($user->hasPermission('clients.manage') || $user->isManager()) {
            $jobs = Job::query()
                ->with('client')
                ->where('title', 'like', "%{$q}%")
                ->orWhere('job_code', 'like', "%{$q}%")
                ->orWhereHas('client', static fn ($cq) => $cq->where('name', 'like', "%{$q}%"))
                ->limit(5)
                ->get();

            foreach ($jobs as $job) {
                $results[] = [
                    'type' => 'Klien & Pekerjaan',
                    'title' => ($job->client?->name ?? $job->title).' ('.$job->job_code.')',
                    'subtitle' => $job->job_type.' · '.Format::dateId($job->job_date),
                    'url' => route('clients.index', ['search' => $job->client?->name ?? $q]),
                ];
            }

            $leads = Lead::query()
                ->where('name', 'like', "%{$q}%")
                ->orWhere('needs', 'like', "%{$q}%")
                ->limit(4)
                ->get();

            foreach ($leads as $lead) {
                $results[] = [
                    'type' => 'Leads',
                    'title' => $lead->name,
                    'subtitle' => $lead->needs.' · '.$lead->status,
                    'url' => route('leads.index', ['search' => $lead->name]),
                ];
            }
        }

        $tasksQuery = Task::query()
            ->where(static function ($sub) use ($q): void {
                $sub->where('title', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%");
            });

        if ($user->isStaff()) {
            $tasksQuery->whereHas('assignees', static fn ($aq) => $aq
                ->where('users.id', $user->id)
                ->where('task_assignments.is_primary', true));
        }

        foreach ($tasksQuery->limit(5)->get() as $task) {
            $results[] = [
                'type' => 'Tugas Request',
                'title' => $task->title,
                'subtitle' => $task->status.' · Progress '.$task->progress_percent.'%',
                'url' => route('tasks.index', ['search' => $task->title]),
            ];
        }

        return response()->json(['results' => $results]);
    }

    public function markNotificationsRead(Request $request): JsonResponse
    {
        AppNotification::query()
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['status' => 'ok']);
    }
}
