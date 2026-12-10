<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Job;
use App\Models\JobCrew;
use App\Models\OperationalExpense;
use App\Models\Payment;
use App\Services\ActivityLogService;
use App\Services\CrewAssignmentService;
use App\Services\FinanceService;
use App\Support\Format;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FinanceController extends Controller
{
    public function __construct(
        private readonly FinanceService $financeService,
        private readonly CrewAssignmentService $crewAssignmentService,
        private readonly ActivityLogService $activityLogService
    ) {}

    public function index(Request $request): View
    {
        $period = (string) $request->query('period', '2026-11');
        $bounds = Format::resolvePeriod($period);

        $summary = $this->financeService->summarizePeriod($period);
        $receivedNetProfit = $this->financeService->receivedNetProfitForPeriod($period);
        $receivedProfitMargin = $summary['total_revenue'] > 0
            ? round(($receivedNetProfit / $summary['total_revenue']) * 100, 2)
            : 0.0;
        $monthlyTrend = $this->financeService->getMonthlyTrend($period, 6);
        $recentTransactions = $this->financeService->getRecentTransactions(8);
        $receivables = $this->financeService->getReportableJobs($period, false)
            ->filter(static fn (Job $j): bool => $j->remainingBalance() > 0)
            ->values();

        $jobs = Job::query()->with('client')->where('status', '!=', 'Dibatalkan')->orderByDesc('job_date')->get();
        $crewAssignments = JobCrew::query()
            ->reportable('all')
            ->with(['crewMember', 'job.client', 'crewPayments'])
            ->get()
            ->filter(static fn (JobCrew $assignment): bool => $assignment->remainingAmount() > 0)
            ->values();

        return view('finance.index', [
            'period' => $bounds['period'],
            'periodLabel' => $bounds['label'],
            'summary' => $summary,
            'receivedNetProfit' => $receivedNetProfit,
            'receivedProfitMargin' => $receivedProfitMargin,
            'monthlyTrend' => $monthlyTrend,
            'recentTransactions' => $recentTransactions,
            'receivables' => $receivables,
            'jobs' => $jobs,
            'crewAssignments' => $crewAssignments,
        ]);
    }

    public function storeTransaction(Request $request): RedirectResponse
    {
        if (! $request->user()->hasPermission('finance.manage')) {
            abort(403, 'Hanya Owner yang dapat mencatat transaksi keuangan.');
        }

        $validated = $request->validate([
            'job_id' => ['required_if:type,Pemasukan,Operasional', 'nullable', 'integer', 'exists:jobs,id'],
            'job_crew_id' => ['required_if:type,Biaya Kru', 'nullable', 'integer', 'exists:job_crew,id'],
            'transaction_date' => ['required', 'date'],
            'type' => ['required', 'in:Pemasukan,Biaya Kru,Operasional'],
            'amount' => ['required', 'string'],
            'method' => ['nullable', 'string', 'max:40'],
            'category' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string'],
        ]);

        $amount = Format::parseCurrency($validated['amount']);
        if ($amount <= 0) {
            return back()->withErrors(['amount' => 'Nominal transaksi harus lebih dari 0.']);
        }

        if ($validated['type'] === 'Biaya Kru') {
            $assignment = JobCrew::query()->findOrFail($validated['job_crew_id']);
            $this->crewAssignmentService->pay(
                $assignment,
                $amount,
                $validated['transaction_date'],
                $validated['method'] ?? 'Transfer Bank',
                null,
                $validated['notes'] ?? null,
                $request->user()
            );

            return back()->with('success', 'Pembayaran biaya kru berhasil dicatat.');
        }

        $job = Job::query()->with('client')->findOrFail($validated['job_id']);

        DB::transaction(function () use ($validated, $amount, $job, $request): void {
            if ($validated['type'] === 'Pemasukan') {
                $seq = (int) Payment::withTrashed()->max('id') + 1;
                Payment::query()->create([
                    'payment_code' => 'PAY-'.now()->format('ym').'-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
                    'job_id' => $job->id,
                    'client_id' => $job->client_id,
                    'payment_date' => $validated['transaction_date'],
                    'amount' => $amount,
                    'payment_stage' => ($validated['notes'] ?? null) ?: 'Pembayaran',
                    'method' => $validated['method'] ?? 'Transfer Bank',
                    'verification_status' => 'Terverifikasi',
                    'notes' => $validated['notes'] ?? null,
                    'recorded_by' => $request->user()->id,
                ]);
            } else {
                $seq = (int) OperationalExpense::withTrashed()->max('id') + 1;
                OperationalExpense::query()->create([
                    'expense_code' => 'EXP-'.now()->format('ym').'-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
                    'job_id' => $job->id,
                    'client_id' => $job->client_id,
                    'expense_date' => $validated['transaction_date'],
                    'name' => ($validated['notes'] ?? null) ?: 'Pengeluaran '.$job->client?->name,
                    'category' => $validated['category'] ?? 'Operasional Lainnya',
                    'amount' => $amount,
                    'notes' => $validated['notes'] ?? null,
                    'recorded_by' => $request->user()->id,
                ]);
            }

            $this->activityLogService->log(
                'finance_transaction_recorded',
                'Keuangan',
                "{$validated['type']} dicatat untuk {$job->client?->name}: ".Format::rupiah($amount),
                $job
            );
        });

        return back()->with('success', 'Transaksi keuangan berhasil dicatat.');
    }

    public function profitTracker(Request $request): View
    {
        $period = (string) $request->query('period', '2026-11');
        $tab = (string) $request->query('tab', 'all'); // all | cancelled
        $search = trim((string) $request->query('search', ''));
        $jobType = (string) $request->query('job_type', '');
        $bounds = Format::resolvePeriod($period);

        $summary = $this->financeService->summarizePeriod($period);
        $reportableJobs = $this->financeService->getReportableJobs($period, false);
        $cancelledJobs = Job::query()
            ->with('client')
            ->where('status', 'Dibatalkan')
            ->orderByDesc('job_date')
            ->get();

        $activeList = $reportableJobs
            ->when($search !== '', static fn ($c) => $c->filter(static fn (Job $j): bool => str_contains(strtolower($j->client?->name ?? ''), strtolower($search)) || str_contains(strtolower($j->title), strtolower($search))))
            ->when($jobType !== '', static fn ($c) => $c->where('job_type', $jobType))
            ->values();

        $topProfitable = $reportableJobs->sortByDesc(static fn (Job $j): int => $j->netProfit())->take(5)->values();

        // Group profit by job_type
        $profitByType = $reportableJobs
            ->groupBy('job_type')
            ->map(static fn ($group, string $type): array => [
                'type' => $type,
                'profit' => (int) $group->sum(static fn (Job $j): int => $j->netProfit()),
            ])
            ->sortByDesc('profit')
            ->values();

        // Group profit by client
        $profitByClient = $reportableJobs
            ->groupBy('client_id')
            ->map(static fn ($group): array => [
                'client' => $group->first()->client?->name ?? '-',
                'profit' => (int) $group->sum(static fn (Job $j): int => $j->netProfit()),
                'revenue' => (int) $group->sum('transaction_amount'),
            ])
            ->sortByDesc('profit')
            ->take(5)
            ->values();

        $monthlyTrend = $this->financeService->getMonthlyTrend($period, 6);
        $clients = Client::query()->orderBy('name')->get();

        return view('finance.profit-tracker', [
            'period' => $bounds['period'],
            'periodLabel' => $bounds['label'],
            'tab' => $tab,
            'search' => $search,
            'jobType' => $jobType,
            'summary' => $summary,
            'jobs' => $tab === 'cancelled' ? $cancelledJobs : $activeList,
            'cancelledCount' => $cancelledJobs->count(),
            'highestProfitJob' => $topProfitable->first(),
            'topProfitable' => $topProfitable,
            'profitByType' => $profitByType,
            'profitByClient' => $profitByClient,
            'monthlyTrend' => $monthlyTrend,
            'clients' => $clients,
        ]);
    }
}
