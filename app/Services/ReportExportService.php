<?php

namespace App\Services;

use App\Models\CompanySetting;
use App\Models\CrewPayment;
use App\Models\DailyReport;
use App\Models\Job;
use App\Models\JobCrew;
use App\Models\OperationalExpense;
use App\Models\Payment;
use App\Models\User;
use App\Support\Format;
use Carbon\Carbon;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportService
{
    public function __construct(private readonly FinanceService $financeService) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array{
     *   key: string,
     *   title: string,
     *   period_label: string,
     *   headers: array<int, string>,
     *   rows: array<int, array<int, string|int|float>>,
     *   summary: array<string, string>,
     *   currency_columns: array<int, int>
     * }
     */
    public function buildReportDataset(string $reportKey, array $filters = []): array
    {
        $period = (string) ($filters['period'] ?? '2026-11');
        $bounds = Format::resolvePeriod($period);
        $periodLabel = $bounds['label'];

        if (! empty($filters['start_date']) && ! empty($filters['end_date'])) {
            $periodLabel = Format::dateId($filters['start_date']).' - '.Format::dateId($filters['end_date']);
        }

        return match ($reportKey) {
            'clients' => $this->clientsReport($bounds, $periodLabel, $filters),
            'jobs' => $this->jobsReport($bounds, $periodLabel, $filters),
            'revenue' => $this->revenueReport($period, $periodLabel),
            'cashflow' => $this->cashflowReport($bounds, $periodLabel),
            'profit' => $this->profitReport($period, $periodLabel),
            'receivables' => $this->receivablesReport($period, $periodLabel),
            'crew' => $this->crewReport($bounds, $periodLabel, $filters),
            'operational' => $this->operationalReport($bounds, $periodLabel, $filters),
            'team' => $this->teamReport($periodLabel),
            'daily-reports' => $this->dailyReportsDataset($filters, $periodLabel),
            default => $this->clientsReport($bounds, $periodLabel, $filters),
        };
    }

    /**
     * @param  array{title: string, period_label: string, headers: array<int, string>, rows: array<int, array<int, string|int|float>>, summary: array<string, string>, currency_columns: array<int, int>}  $dataset
     */
    public function downloadExcel(array $dataset, string $filename): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan');

        $companyName = CompanySetting::getValue('company_name', 'Voda Trip') ?: 'Voda Trip';
        $lastColIndex = max(1, count($dataset['headers']));
        $lastCol = Coordinate::stringFromColumnIndex($lastColIndex);

        // Title block
        $sheet->setCellValue('A1', strtoupper($companyName).' — '.$dataset['title']);
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '12334F']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'horizontal' => Alignment::HORIZONTAL_LEFT],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $sheet->setCellValue('A2', 'Periode: '.$dataset['period_label'].'   |   Tanggal Export: '.Format::dateId(now()).'   |   Total Data: '.count($dataset['rows']));
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['size' => 10, 'color' => ['rgb' => '172B3A']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F4F6F7']],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(20);

        // Headers row 4
        $headerRow = 4;
        foreach ($dataset['headers'] as $idx => $header) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue($col.$headerRow, $header);
        }
        $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '28596B']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(22);

        // Data rows
        $rowNum = 5;
        $currencyCols = array_flip($dataset['currency_columns']);
        foreach ($dataset['rows'] as $row) {
            foreach ($row as $colIdx => $cellVal) {
                $col = Coordinate::stringFromColumnIndex($colIdx + 1);
                if (isset($currencyCols[$colIdx]) && is_numeric($cellVal)) {
                    $sheet->setCellValue($col.$rowNum, (float) $cellVal);
                    $sheet->getStyle($col.$rowNum)->getNumberFormat()->setFormatCode('"Rp"#,##0');
                } else {
                    $sheet->setCellValue($col.$rowNum, $cellVal);
                }
            }
            $rowNum++;
        }

        if ($rowNum > 5) {
            $lastDataRow = $rowNum - 1;
            $sheet->getStyle("A{$headerRow}:{$lastCol}{$lastDataRow}")->applyFromArray([
                'borders' => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E5E9ED']],
                ],
            ]);
        }

        // Summary footer
        if (! empty($dataset['summary'])) {
            $summaryRow = $rowNum + 1;
            $parts = [];
            foreach ($dataset['summary'] as $k => $v) {
                $parts[] = "{$k}: {$v}";
            }
            $sheet->setCellValue("A{$summaryRow}", implode('   |   ', $parts));
            $sheet->mergeCells("A{$summaryRow}:{$lastCol}{$summaryRow}");
            $sheet->getStyle("A{$summaryRow}")->getFont()->setBold(true)->getColor()->setRGB('12334F');
        }

        for ($c = 1; $c <= $lastColIndex; $c++) {
            $col = Coordinate::stringFromColumnIndex($c);
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        return response()->streamDownload(static function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @param  array{title: string, period_label: string, headers: array<int, string>, rows: array<int, array<int, string|int|float>>, summary: array<string, string>, currency_columns: array<int, int>}  $dataset
     */
    public function downloadPdf(array $dataset, string $filename): Response
    {
        $html = view('exports.report-pdf', [
            'dataset' => $dataset,
            'companyName' => CompanySetting::getValue('company_name', 'Voda Trip') ?: 'Voda Trip',
            'companyEmail' => CompanySetting::getValue('company_email', 'halo@vodatrip.id') ?: 'halo@vodatrip.id',
            'companyWebsite' => CompanySetting::getValue('company_website', 'vodatrip.id') ?: 'vodatrip.id',
            'exportDate' => Format::dateId(now()),
            'isPrint' => false,
        ])->render();

        $options = new Options;
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', count($dataset['headers']) > 8 ? 'landscape' : 'portrait');
        $dompdf->render();

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * @param  array{start: Carbon|null, end: Carbon|null}  $bounds
     * @param  array<string, mixed>  $filters
     */
    private function clientsReport(array $bounds, string $periodLabel, array $filters): array
    {
        $jobs = Job::query()
            ->with(['client', 'payments', 'crewAssignments.crewMember', 'operationalExpenses'])
            ->where('status', '!=', 'Dibatalkan')
            ->when($bounds['start'] && $bounds['end'], static function (Builder $q) use ($bounds): void {
                $q->where('job_date', '>=', $bounds['start']->toDateString())
                    ->where('job_date', '<', $bounds['end']->copy()->addDay()->toDateString());
            })
            ->when(! empty($filters['status']), static fn (Builder $q) => $q->where('status', $filters['status']))
            ->orderBy('job_code')
            ->get();

        $rows = [];
        foreach ($jobs as $idx => $job) {
            $rows[] = [
                $idx + 1,
                $job->job_code,
                $job->client?->name ?? '-',
                $job->job_type,
                Format::dateId($job->job_date),
                $job->status,
                $job->city ?? '-',
                $job->crewNamesSummary(),
                (int) $job->transaction_amount,
                $job->totalPaid(),
                $job->remainingBalance(),
                $job->totalCrewCost(),
                $job->totalOperationalCost(),
                $job->netProfit(),
            ];
        }

        return [
            'key' => 'clients',
            'title' => 'Laporan Database Klien & Transaksi',
            'period_label' => $periodLabel,
            'headers' => ['No', 'ID Pekerjaan', 'Nama Klien', 'Jenis Pekerjaan', 'Tanggal', 'Status', 'Kota', 'Kru', 'Nilai Transaksi', 'Sudah Dibayar', 'Sisa Tagihan', 'Biaya Kru', 'Biaya Lain', 'Laba Bersih'],
            'rows' => $rows,
            'currency_columns' => [8, 9, 10, 11, 12, 13],
            'summary' => [
                'Total Klien' => (string) $jobs->pluck('client_id')->unique()->count(),
                'Total Pekerjaan' => (string) $jobs->count(),
                'Total Transaksi' => Format::rupiah($jobs->sum('transaction_amount')),
                'Total Laba Bersih' => Format::rupiah($jobs->sum(static fn (Job $j): int => $j->netProfit())),
            ],
        ];
    }

    /**
     * @param  array{start: Carbon|null, end: Carbon|null}  $bounds
     * @param  array<string, mixed>  $filters
     */
    private function jobsReport(array $bounds, string $periodLabel, array $filters): array
    {
        $jobs = Job::query()
            ->with(['client', 'crewAssignments.crewMember'])
            ->when($bounds['start'] && $bounds['end'], static function (Builder $q) use ($bounds): void {
                $q->where('job_date', '>=', $bounds['start']->toDateString())
                    ->where('job_date', '<', $bounds['end']->copy()->addDay()->toDateString());
            })
            ->when(! empty($filters['category']), static fn (Builder $q) => $q->where('job_type', $filters['category']))
            ->orderBy('job_date')
            ->get();

        $rows = $jobs->map(static fn (Job $j, int $i): array => [
            $i + 1,
            $j->job_code,
            $j->client?->name ?? '-',
            $j->title,
            $j->job_type,
            Format::dateId($j->job_date),
            $j->city ?? '-',
            $j->preparation_status,
            $j->status,
            $j->crewNamesSummary(),
            (int) $j->transaction_amount,
        ])->values()->all();

        return [
            'key' => 'jobs',
            'title' => 'Laporan Daftar Pekerjaan',
            'period_label' => $periodLabel,
            'headers' => ['No', 'ID Pekerjaan', 'Klien', 'Judul', 'Jenis', 'Tanggal', 'Kota', 'Persiapan', 'Status', 'Kru', 'Nominal'],
            'rows' => $rows,
            'currency_columns' => [10],
            'summary' => [
                'Total Pekerjaan' => (string) $jobs->count(),
                'Selesai' => (string) $jobs->where('status', 'Selesai')->count(),
            ],
        ];
    }

    private function revenueReport(string $period, string $periodLabel): array
    {
        $jobs = $this->financeService->getReportableJobs($period);
        $summary = $this->financeService->summarizePeriod($period);

        $rows = $jobs->map(static fn (Job $j, int $i): array => [
            $i + 1,
            $j->job_code,
            $j->client?->name ?? '-',
            $j->job_type,
            Format::dateId($j->job_date),
            $j->status,
            (int) $j->transaction_amount,
            $j->totalPaid(),
            $j->remainingBalance(),
        ])->values()->all();

        return [
            'key' => 'revenue',
            'title' => 'Laporan Omzet Penjualan',
            'period_label' => $periodLabel,
            'headers' => ['No', 'ID Pekerjaan', 'Klien', 'Jenis Pekerjaan', 'Tanggal', 'Status', 'Nominal Transaksi', 'Terbayar', 'Sisa Tagihan'],
            'rows' => $rows,
            'currency_columns' => [6, 7, 8],
            'summary' => [
                'Total Omzet' => Format::rupiah($summary['total_revenue']),
                'Total Terbayar' => Format::rupiah($summary['total_paid']),
                'Sisa Piutang' => Format::rupiah($summary['total_receivables']),
            ],
        ];
    }

    /**
     * @param  array{start: Carbon|null, end: Carbon|null}  $bounds
     */
    private function cashflowReport(array $bounds, string $periodLabel): array
    {
        $payments = Payment::query()
            ->with(['client', 'job'])
            ->where('verification_status', '!=', 'Ditolak')
            ->when($bounds['start'] && $bounds['end'], static fn (Builder $q) => $q->where('payment_date', '>=', $bounds['start']->toDateString())
                ->where('payment_date', '<', $bounds['end']->copy()->addDay()->toDateString()))
            ->get()
            ->map(static fn (Payment $p): array => [
                'date' => $p->payment_date,
                'row' => [Format::dateId($p->payment_date), 'Pemasukan', $p->client?->name ?? '-', $p->payment_stage ?? 'Pembayaran', $p->method, (int) $p->amount, 0],
            ]);

        $expenses = OperationalExpense::query()
            ->with('client')
            ->when($bounds['start'] && $bounds['end'], static fn (Builder $q) => $q->where('expense_date', '>=', $bounds['start']->toDateString())
                ->where('expense_date', '<', $bounds['end']->copy()->addDay()->toDateString()))
            ->get()
            ->map(static fn (OperationalExpense $e): array => [
                'date' => $e->expense_date,
                'row' => [Format::dateId($e->expense_date), 'Operasional', $e->client?->name ?? 'Umum', $e->name, $e->category, 0, (int) $e->amount],
            ]);

        $crewOut = CrewPayment::query()
            ->with(['jobCrew.job.client', 'jobCrew.crewMember'])
            ->when($bounds['start'] && $bounds['end'], static fn (Builder $q) => $q->where('paid_date', '>=', $bounds['start']->toDateString())
                ->where('paid_date', '<', $bounds['end']->copy()->addDay()->toDateString()))
            ->get()
            ->map(static function (CrewPayment $payment): array {
                $isRefund = $payment->type === CrewPayment::TYPE_REFUND;
                $assignment = $payment->jobCrew;

                return [
                    'date' => $payment->paid_date,
                    'row' => [
                        Format::dateId($payment->paid_date),
                        $isRefund ? 'Refund Kru' : 'Biaya Kru',
                        $assignment?->job?->client?->name ?? '-',
                        ($isRefund ? 'Refund honor ' : 'Honor ').($assignment?->crewMember?->name ?? 'Kru'),
                        $payment->method,
                        $isRefund ? (int) $payment->amount : 0,
                        $isRefund ? 0 : (int) $payment->amount,
                    ],
                ];
            });

        $merged = $payments->concat($expenses)->concat($crewOut)->sortByDesc(static fn (array $r): int => $r['date']->timestamp)->values();
        $rows = $merged->pluck('row')->all();
        $totalIn = array_sum(array_column($rows, 5));
        $totalOut = array_sum(array_column($rows, 6));

        return [
            'key' => 'cashflow',
            'title' => 'Laporan Arus Kas Aktual',
            'period_label' => $periodLabel,
            'headers' => ['Tanggal', 'Tipe', 'Klien / Pihak', 'Keterangan', 'Metode / Kategori', 'Kas Masuk', 'Kas Keluar'],
            'rows' => $rows,
            'currency_columns' => [5, 6],
            'summary' => [
                'Total Kas Masuk' => Format::rupiah($totalIn),
                'Total Kas Keluar' => Format::rupiah($totalOut),
                'Arus Kas Bersih' => Format::rupiah($totalIn - $totalOut),
            ],
        ];
    }

    private function profitReport(string $period, string $periodLabel): array
    {
        $jobs = $this->financeService->getReportableJobs($period);
        $summary = $this->financeService->summarizePeriod($period);

        $rows = $jobs->map(static fn (Job $j, int $i): array => [
            $i + 1,
            $j->client?->name ?? '-',
            $j->job_type,
            (int) $j->transaction_amount,
            $j->totalPaid(),
            $j->remainingBalance(),
            $j->totalCrewCost(),
            $j->totalOperationalCost(),
            $j->netProfit(),
            Format::percent($j->profitMargin()),
        ])->values()->all();

        return [
            'key' => 'profit',
            'title' => 'Laporan Keuntungan & Margin',
            'period_label' => $periodLabel,
            'headers' => ['No', 'Nama Klien', 'Jenis Pekerjaan', 'Transaksi', 'Dibayar', 'Sisa Tagihan', 'Biaya Kru', 'Biaya Lain', 'Laba Bersih', 'Margin'],
            'rows' => $rows,
            'currency_columns' => [3, 4, 5, 6, 7, 8],
            'summary' => [
                'Total Omzet' => Format::rupiah($summary['total_revenue']),
                'Total Biaya' => Format::rupiah($summary['total_cost']),
                'Total Laba Bersih' => Format::rupiah($summary['net_profit']),
                'Margin Perusahaan' => Format::percent($summary['profit_margin']),
            ],
        ];
    }

    private function receivablesReport(string $period, string $periodLabel): array
    {
        $jobs = $this->financeService->getReportableJobs($period)
            ->filter(static fn (Job $j): bool => $j->remainingBalance() > 0)
            ->values();

        $rows = $jobs->map(static fn (Job $j, int $i): array => [
            $i + 1,
            $j->job_code,
            $j->client?->name ?? '-',
            Format::dateId($j->job_date),
            $j->paymentStatus(),
            (int) $j->transaction_amount,
            $j->totalPaid(),
            $j->remainingBalance(),
        ])->all();

        return [
            'key' => 'receivables',
            'title' => 'Laporan Piutang Klien',
            'period_label' => $periodLabel,
            'headers' => ['No', 'ID Pekerjaan', 'Nama Klien', 'Tanggal Pekerjaan', 'Status Bayar', 'Nilai Transaksi', 'Sudah Dibayar', 'Sisa Piutang'],
            'rows' => $rows,
            'currency_columns' => [5, 6, 7],
            'summary' => [
                'Klien Belum Lunas' => (string) $jobs->count(),
                'Total Piutang' => Format::rupiah($jobs->sum(static fn (Job $j): int => $j->remainingBalance())),
            ],
        ];
    }

    /**
     * @param  array{start: Carbon|null, end: Carbon|null}  $bounds
     * @param  array<string, mixed>  $filters
     */
    private function crewReport(array $bounds, string $periodLabel, array $filters): array
    {
        $items = JobCrew::query()
            ->reportable($bounds['period'])
            ->with(['job.client', 'crewMember', 'crewPayments'])
            ->when(! empty($filters['category']), static fn (Builder $q) => $q->where('position', $filters['category']))
            ->get()
            ->sortByDesc(static fn (JobCrew $assignment): int => $assignment->job?->job_date?->timestamp ?? 0)
            ->values();

        $rows = $items->map(static fn (JobCrew $jc, int $i): array => [
            $i + 1,
            $jc->job?->client?->name ?? '-',
            $jc->crewMember?->name ?? '-',
            $jc->position,
            Format::dateId($jc->job?->job_date),
            (int) $jc->fee,
            $jc->paidAmount(),
            $jc->remainingAmount(),
            $jc->payment_status,
        ])->all();

        return [
            'key' => 'crew',
            'title' => 'Laporan Biaya & Honor Kru',
            'period_label' => $periodLabel,
            'headers' => ['No', 'Klien / Pekerjaan', 'Nama Kru', 'Posisi', 'Tanggal Pekerjaan', 'Nominal Honor', 'Sudah Dibayar', 'Sisa Honor', 'Status Pembayaran'],
            'rows' => $rows,
            'currency_columns' => [5, 6, 7],
            'summary' => [
                'Total Penugasan' => (string) $items->count(),
                'Total Biaya Kru' => Format::rupiah($items->sum('fee')),
                'Sudah Dibayar' => Format::rupiah($items->sum(static fn (JobCrew $assignment): int => $assignment->paidAmount())),
                'Belum Dibayar' => Format::rupiah($items->sum(static fn (JobCrew $assignment): int => $assignment->remainingAmount())),
            ],
        ];
    }

    /**
     * @param  array{start: Carbon|null, end: Carbon|null}  $bounds
     * @param  array<string, mixed>  $filters
     */
    private function operationalReport(array $bounds, string $periodLabel, array $filters): array
    {
        $items = OperationalExpense::query()
            ->with('client')
            ->when($bounds['start'] && $bounds['end'], static function (Builder $q) use ($bounds): void {
                $q->where('expense_date', '>=', $bounds['start']->toDateString())
                    ->where('expense_date', '<', $bounds['end']->copy()->addDay()->toDateString());
            })
            ->when(! empty($filters['category']), static fn (Builder $q) => $q->where('category', $filters['category']))
            ->orderByDesc('expense_date')
            ->get();

        $rows = $items->map(static fn (OperationalExpense $e, int $i): array => [
            $i + 1,
            Format::dateId($e->expense_date),
            $e->name,
            $e->category,
            $e->client?->name ?? 'Umum / Beberapa klien',
            (int) $e->amount,
            $e->notes ?? '-',
        ])->all();

        return [
            'key' => 'operational',
            'title' => 'Laporan Biaya Operasional',
            'period_label' => $periodLabel,
            'headers' => ['No', 'Tanggal', 'Nama Pengeluaran', 'Kategori', 'Terkait Klien', 'Nominal', 'Catatan'],
            'rows' => $rows,
            'currency_columns' => [5],
            'summary' => [
                'Total Transaksi' => (string) $items->count(),
                'Total Pengeluaran' => Format::rupiah($items->sum('amount')),
            ],
        ];
    }

    private function teamReport(string $periodLabel): array
    {
        $users = User::query()->with(['role', 'assignedTasks', 'dailyReports'])->orderBy('id')->get();

        $rows = $users->map(static function (User $u, int $i): array {
            $totalTasks = $u->assignedTasks->count();
            $doneTasks = $u->assignedTasks->where('status', 'Selesai')->count();
            $progress = $totalTasks > 0 ? round(($doneTasks / $totalTasks) * 100) : 0;

            return [
                $i + 1,
                $u->name,
                $u->email,
                $u->role?->name ?? '-',
                $u->is_active ? 'Aktif' : 'Nonaktif',
                $totalTasks,
                $doneTasks,
                $progress.'%',
                $u->dailyReports->count(),
            ];
        })->all();

        return [
            'key' => 'team',
            'title' => 'Laporan Kinerja Anggota Tim',
            'period_label' => $periodLabel,
            'headers' => ['No', 'Nama', 'Email', 'Role', 'Status', 'Total Tugas', 'Selesai', 'Progress', 'Laporan Harian'],
            'rows' => $rows,
            'currency_columns' => [],
            'summary' => [
                'Total Anggota' => (string) $users->count(),
                'Anggota Aktif' => (string) $users->where('is_active', true)->count(),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function dailyReportsDataset(array $filters, string $periodLabel): array
    {
        $reports = DailyReport::query()
            ->with(['user', 'task'])
            ->when(! empty($filters['user_id']), static fn (Builder $q) => $q->where('user_id', $filters['user_id']))
            ->when(! empty($filters['task_type']), static fn (Builder $q) => $q->where('task_type', $filters['task_type']))
            ->when(! empty($filters['start_date']), static fn (Builder $q) => $q->whereDate('report_date', '>=', $filters['start_date']))
            ->when(! empty($filters['end_date']), static fn (Builder $q) => $q->whereDate('report_date', '<=', $filters['end_date']))
            ->orderByDesc('report_date')
            ->get();

        $rows = $reports->map(static fn (DailyReport $r, int $i): array => [
            $i + 1,
            Format::dateId($r->report_date),
            $r->user?->name ?? '-',
            $r->task_type,
            $r->description,
            Format::dateId($r->due_date),
            $r->notes ?? '-',
        ])->all();

        return [
            'key' => 'daily-reports',
            'title' => 'Laporan Harian Tim',
            'period_label' => $periodLabel,
            'headers' => ['No', 'Tanggal', 'PIC', 'Tipe Tugas', 'Uraian Tugas', 'Tenggat Waktu', 'Catatan'],
            'rows' => $rows,
            'currency_columns' => [],
            'summary' => [
                'Total Laporan' => (string) $reports->count(),
                'Rutinan' => (string) $reports->where('task_type', 'Rutinan')->count(),
                'By Request' => (string) $reports->where('task_type', 'By Request')->count(),
            ],
        ];
    }
}
