<?php

namespace App\Services;

use App\Models\CrewPayment;
use App\Models\Job;
use App\Models\JobCrew;
use App\Models\OperationalExpense;
use App\Models\Payment;
use App\Support\Format;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class FinanceService
{
    /**
     * @return Collection<int, Job>
     */
    public function getReportableJobs(?string $period = '2026-11', bool $includeCancelled = false): Collection
    {
        $bounds = Format::resolvePeriod($period);

        $query = Job::query()
            ->with(['client', 'payments', 'crewAssignments.crewMember', 'crewAssignments.crewPayments', 'operationalExpenses'])
            ->when(! $includeCancelled, static fn (Builder $q) => $q->where('status', '!=', 'Dibatalkan'))
            ->when($bounds['start'] && $bounds['end'], static function (Builder $q) use ($bounds): void {
                $q->where('job_date', '>=', $bounds['start']->toDateString())
                    ->where('job_date', '<', $bounds['end']->copy()->addDay()->toDateString());
            })
            ->orderByDesc('transaction_amount')
            ->orderByDesc('job_date');

        return $query->get();
    }

    public function receivedNetProfitForPeriod(?string $period = '2026-11'): int
    {
        return (int) $this->getReportableJobs($period, true)
            ->sum(static fn (Job $job): int => $job->receivedNetProfit());
    }

    /**
     * @return array{
     *   total_jobs: int,
     *   active_jobs: int,
     *   completed_jobs: int,
     *   total_clients: int,
     *   total_revenue: int,
     *   total_paid: int,
     *   total_receivables: int,
     *   unpaid_clients_count: int,
     *   paid_clients_count: int,
     *   total_crew_cost: int,
     *   paid_crew_cost: int,
     *   unpaid_crew_cost: int,
     *   total_operational_cost: int,
     *   total_cost: int,
     *   net_profit: int,
     *   profit_margin: float,
     *   collection_rate: float,
     *   crew_cost_ratio: float,
     *   operational_cost_ratio: float,
     *   cash_inflow: int,
     *   cash_outflow: int,
     *   net_cashflow: int
     * }
     */
    public function summarizePeriod(?string $period = '2026-11'): array
    {
        $bounds = Format::resolvePeriod($period);
        $jobs = $this->getReportableJobs($period, false);
        $cancelledJobs = Job::query()
            ->with(['payments'])
            ->where('status', 'Dibatalkan')
            ->when($bounds['start'] && $bounds['end'], static function (Builder $q) use ($bounds): void {
                $q->where('job_date', '>=', $bounds['start']->toDateString())
                    ->where('job_date', '<', $bounds['end']->copy()->addDay()->toDateString());
            })
            ->get();

        $totalRevenue = (int) $jobs->sum(static fn (Job $job): int => $job->effectiveRevenue())
            + (int) $cancelledJobs->sum(static fn (Job $job): int => $job->totalPaid());
        $totalPaid = (int) $jobs->sum(static fn (Job $job): int => $job->totalPaid())
            + (int) $cancelledJobs->sum(static fn (Job $job): int => $job->totalPaid());
        $totalReceivables = (int) $jobs->sum(static fn (Job $job): int => $job->remainingBalance());
        $totalCrewCost = (int) $jobs->sum(static fn (Job $job): int => $job->totalCrewCost());

        $paidCrewCost = (int) $jobs->sum(static function (Job $job): int {
            return (int) $job->crewAssignments->sum(
                static fn (JobCrew $assignment): int => $assignment->paidAmount()
            );
        });
        $unpaidCrewCost = max(0, $totalCrewCost - $paidCrewCost);

        $jobLinkedOpEx = (int) $jobs->sum(static fn (Job $job): int => $job->totalOperationalCost())
            + (int) $cancelledJobs->sum(static fn (Job $job): int => $job->totalOperationalCost());
        $generalOpExQuery = OperationalExpense::query()->whereNull('job_id');
        if ($bounds['start'] && $bounds['end']) {
            $generalOpExQuery->where('expense_date', '>=', $bounds['start']->toDateString())
                ->where('expense_date', '<', $bounds['end']->copy()->addDay()->toDateString());
        }
        $generalOpEx = (int) $generalOpExQuery->sum('amount');

        $totalOpEx = $jobLinkedOpEx + $generalOpEx;
        $totalCost = $totalCrewCost + $totalOpEx;
        $netProfit = $totalRevenue - $totalCost;

        $profitMargin = $totalRevenue > 0 ? round(($netProfit / $totalRevenue) * 100, 2) : 0.0;
        $collectionRate = $totalRevenue > 0 ? round(($totalPaid / $totalRevenue) * 100, 2) : 0.0;
        $crewRatio = $totalRevenue > 0 ? round(($totalCrewCost / $totalRevenue) * 100, 2) : 0.0;
        $opexRatio = $totalRevenue > 0 ? round(($totalOpEx / $totalRevenue) * 100, 2) : 0.0;

        $completedJobs = $jobs->where('status', 'Selesai')->count();
        $activeJobs = $jobs->where('status', '!=', 'Selesai')->count();
        $unpaidClientsCount = $jobs->filter(static fn (Job $j): bool => $j->remainingBalance() > 0)->pluck('client_id')->unique()->count();
        $paidClientsCount = $jobs->filter(static fn (Job $j): bool => $j->remainingBalance() === 0 && $j->transaction_amount > 0)->pluck('client_id')->unique()->count();

        // Actual Cashflow (money actually received & paid out during the period)
        $cashInQuery = Payment::query()
            ->where('verification_status', '!=', 'Ditolak')
            ->whereHas('job');
        $crewOutQuery = CrewPayment::query()->selectRaw(
            'COALESCE(SUM(CASE WHEN type = ? THEN amount WHEN type = ? THEN -amount ELSE 0 END), 0) AS net_outflow',
            [CrewPayment::TYPE_PAYMENT, CrewPayment::TYPE_REFUND]
        );
        $opexOutQuery = OperationalExpense::query();

        if ($bounds['start'] && $bounds['end']) {
            $startDate = $bounds['start']->toDateString();
            $endDate = $bounds['end']->copy()->addDay()->toDateString();
            $cashInQuery->where('payment_date', '>=', $startDate)
                ->where('payment_date', '<', $endDate);
            $crewOutQuery->where('paid_date', '>=', $startDate)
                ->where('paid_date', '<', $endDate);
            $opexOutQuery->where('expense_date', '>=', $startDate)
                ->where('expense_date', '<', $endDate);
        }

        $cashInflow = (int) $cashInQuery->sum('amount');
        $cashOutflow = (int) $crewOutQuery->value('net_outflow') + (int) $opexOutQuery->sum('amount');

        return [
            'total_jobs' => $jobs->count(),
            'active_jobs' => $activeJobs,
            'completed_jobs' => $completedJobs,
            'total_clients' => $jobs->pluck('client_id')->unique()->count(),
            'total_revenue' => $totalRevenue,
            'total_paid' => $totalPaid,
            'total_receivables' => $totalReceivables,
            'unpaid_clients_count' => $unpaidClientsCount,
            'paid_clients_count' => $paidClientsCount,
            'total_crew_cost' => $totalCrewCost,
            'paid_crew_cost' => $paidCrewCost,
            'unpaid_crew_cost' => $unpaidCrewCost,
            'total_operational_cost' => $totalOpEx,
            'total_cost' => $totalCost,
            'net_profit' => $netProfit,
            'profit_margin' => $profitMargin,
            'collection_rate' => $collectionRate,
            'crew_cost_ratio' => $crewRatio,
            'operational_cost_ratio' => $opexRatio,
            'cash_inflow' => $cashInflow,
            'cash_outflow' => $cashOutflow,
            'net_cashflow' => $cashInflow - $cashOutflow,
        ];
    }

    /**
     * Monthly series ending on the selected period month (6 months).
     *
     * @return array<int, array{month_key: string, label: string, revenue: int, cost: int, profit: int, jobs_count: int}>
     */
    public function getMonthlyTrend(?string $period = '2026-11', int $months = 6): array
    {
        $bounds = Format::resolvePeriod($period);
        $anchor = ($bounds['end'] ?? Carbon::create(2026, 11, 1))->copy()->startOfMonth();

        $shortMonths = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        $series = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $monthStart = $anchor->copy()->subMonths($i)->startOfMonth();
            $key = $monthStart->format('Y-m');
            $summary = $this->summarizePeriod($key);
            $series[] = [
                'month_key' => $key,
                'label' => $shortMonths[$monthStart->month],
                'revenue' => $summary['total_revenue'],
                'cost' => $summary['total_cost'],
                'profit' => $this->receivedNetProfitForPeriod($key),
                'jobs_count' => $summary['total_jobs'],
            ];
        }

        return $series;
    }

    /**
     * @return Collection<int, array{id: int, type: string, title: string, date: Carbon, category: string, amount: int, is_inflow: bool}>
     */
    public function getRecentTransactions(int $limit = 10): Collection
    {
        $inflows = Payment::query()
            ->with(['client', 'job'])
            ->where('verification_status', '!=', 'Ditolak')
            ->latest('payment_date')
            ->limit($limit)
            ->get()
            ->map(static fn (Payment $p): array => [
                'id' => $p->id,
                'type' => 'payment',
                'title' => ($p->payment_stage ? $p->payment_stage.' ' : 'Pembayaran ').($p->client?->name ?? ''),
                'date' => $p->payment_date,
                'category' => 'Pemasukan',
                'amount' => $p->amount,
                'is_inflow' => true,
            ]);

        $crewOut = CrewPayment::query()
            ->with(['jobCrew.job.client', 'jobCrew.crewMember'])
            ->latest('paid_date')
            ->limit($limit)
            ->get()
            ->map(static function (CrewPayment $payment): array {
                $isRefund = $payment->type === CrewPayment::TYPE_REFUND;
                $assignment = $payment->jobCrew;

                return [
                    'id' => $payment->id,
                    'type' => $isRefund ? 'crew_refund' : 'crew',
                    'title' => ($isRefund ? 'Refund honor ' : 'Honor ')
                        .($assignment?->crewMember?->name ?? 'Kru').' · '.($assignment?->job?->client?->name ?? ''),
                    'date' => $payment->paid_date,
                    'category' => $isRefund ? 'Refund kru' : 'Biaya kru',
                    'amount' => (int) $payment->amount,
                    'is_inflow' => $isRefund,
                ];
            });

        $opexOut = OperationalExpense::query()
            ->with('client')
            ->latest('expense_date')
            ->limit($limit)
            ->get()
            ->map(static fn (OperationalExpense $op): array => [
                'id' => $op->id,
                'type' => 'expense',
                'title' => $op->name,
                'date' => $op->expense_date,
                'category' => 'Operasional',
                'amount' => $op->amount,
                'is_inflow' => false,
            ]);

        return $inflows
            ->concat($crewOut)
            ->concat($opexOut)
            ->sortByDesc(static fn (array $row): int => $row['date']->timestamp)
            ->take($limit)
            ->values();
    }
}
