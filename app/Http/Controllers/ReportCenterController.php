<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\User;
use App\Services\FinanceService;
use App\Services\ReportExportService;
use App\Support\Format;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportCenterController extends Controller
{
    public function __construct(
        private readonly FinanceService $financeService,
        private readonly ReportExportService $reportExportService
    ) {
    }

    public function index(Request $request): View
    {
        $period = (string) $request->query('period', '2026-11');
        $bounds = Format::resolvePeriod($period);
        $summary = $this->financeService->summarizePeriod($period);
        $leadsCount = Lead::query()->count();
        $teamCount = User::query()->where('is_active', true)->count();

        $cards = [
            ['num' => '01', 'key' => 'clients', 'title' => 'Laporan Klien', 'desc' => 'Ringkasan transaksi dan profil klien.', 'metric' => $summary['total_clients'].' klien'],
            ['num' => '02', 'key' => 'jobs', 'title' => 'Laporan Pekerjaan', 'desc' => 'Status, persiapan, dan penyelesaian.', 'metric' => $summary['total_jobs'].' pekerjaan'],
            ['num' => '03', 'key' => 'revenue', 'title' => 'Laporan Omzet', 'desc' => 'Performa pendapatan per periode.', 'metric' => Format::rupiah($summary['total_revenue'])],
            ['num' => '04', 'key' => 'profit', 'title' => 'Laporan Keuntungan', 'desc' => 'Laba bersih dan margin transaksi.', 'metric' => Format::rupiah($summary['net_profit'])],
            ['num' => '05', 'key' => 'crew', 'title' => 'Laporan Biaya Kru', 'desc' => 'Honor, penugasan, dan pembayaran.', 'metric' => Format::rupiah($summary['total_crew_cost'])],
            ['num' => '06', 'key' => 'operational', 'title' => 'Laporan Operasional', 'desc' => 'Pengeluaran berdasarkan kategori.', 'metric' => Format::rupiah($summary['total_operational_cost'])],
            ['num' => '07', 'key' => 'receivables', 'title' => 'Laporan Piutang', 'desc' => 'Tagihan dan pembayaran bertahap.', 'metric' => Format::rupiah($summary['total_receivables'])],
            ['num' => '08', 'key' => 'leads', 'title' => 'Laporan Leads', 'desc' => 'Sumber prospek dan konversi deal.', 'metric' => $leadsCount.' leads'],
            ['num' => '09', 'key' => 'team', 'title' => 'Laporan Kinerja Tim', 'desc' => 'Produktivitas dan progres pekerjaan.', 'metric' => $teamCount.' anggota'],
            ['num' => '10', 'key' => 'cashflow', 'title' => 'Laporan Arus Kas', 'desc' => 'Kas masuk dan kas keluar aktual.', 'metric' => Format::rupiah($summary['net_cashflow'])],
        ];

        return view('reports.index', [
            'period' => $bounds['period'],
            'periodLabel' => $bounds['label'],
            'cards' => $cards,
        ]);
    }

    public function preview(Request $request, string $type): View
    {
        $dataset = $this->reportExportService->buildReportDataset($type, $request->all());

        return view('reports.preview', [
            'dataset' => $dataset,
            'period' => $request->query('period', '2026-11'),
            'type' => $type,
        ]);
    }

    public function exportExcel(Request $request, string $type): StreamedResponse
    {
        $dataset = $this->reportExportService->buildReportDataset($type, $request->all());

        return $this->reportExportService->downloadExcel($dataset, "laporan-{$type}-vodatrip.xlsx");
    }

    public function exportPdf(Request $request, string $type): Response
    {
        $dataset = $this->reportExportService->buildReportDataset($type, $request->all());

        return $this->reportExportService->downloadPdf($dataset, "laporan-{$type}-vodatrip.pdf");
    }

    public function print(Request $request, string $type): View
    {
        $dataset = $this->reportExportService->buildReportDataset($type, $request->all());

        return view('exports.report-pdf', [
            'dataset' => $dataset,
            'companyName' => \App\Models\CompanySetting::getValue('company_name', 'Voda Trip') ?: 'Voda Trip',
            'companyEmail' => \App\Models\CompanySetting::getValue('company_email', 'halo@vodatrip.id') ?: 'halo@vodatrip.id',
            'companyWebsite' => \App\Models\CompanySetting::getValue('company_website', 'vodatrip.id') ?: 'vodatrip.id',
            'exportDate' => Format::dateId(now()),
            'isPrint' => true,
        ]);
    }
}
