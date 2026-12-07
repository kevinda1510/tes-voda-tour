<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\DailyReport;
use App\Models\Job;
use App\Models\JobCrew;
use App\Models\Lead;
use App\Models\LeadFollowup;
use App\Models\OperationalExpense;
use App\Models\Payment;
use App\Models\RoutineTask;
use App\Models\Task;
use App\Models\User;
use App\Services\FinanceService;
use Database\Seeders\VodaTripSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class AllFeaturesEndToEndTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(VodaTripSeeder::class);
    }

    public function test_login_logout_and_inactive_user_blocking(): void
    {
        $this->get(route('login'))->assertOk();

        $owner = User::query()->where('email', 'ono@vodatrip.co')->firstOrFail();

        $this->post(route('login.attempt'), [
            'email' => $owner->email,
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($owner);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();

        // Inactive staff cannot login
        $staff = User::query()->where('email', 'dalfa@vodatrip.id')->firstOrFail();
        $staff->update(['is_active' => false]);

        $this->post(route('login.attempt'), [
            'email' => $staff->email,
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_all_owner_get_pages_render_without_errors(): void
    {
        $owner = User::query()->where('email', 'ono@vodatrip.co')->firstOrFail();
        $this->actingAs($owner);

        $routes = [
            route('dashboard'),
            route('tasks.index'),
            route('tasks.index', ['view' => 'kanban']),
            route('checklists.index'),
            route('daily-reports.index'),
            route('schedules.index'),
            route('schedules.index', ['view' => 'week']),
            route('schedules.index', ['view' => 'day']),
            route('clients.index'),
            route('leads.index'),
            route('followups.index'),
            route('finance.index'),
            route('profit.index'),
            route('profit.index', ['tab' => 'cancelled']),
            route('receivables.index'),
            route('crew-costs.index'),
            route('operational-expenses.index'),
            route('team.index'),
            route('reports.index'),
            route('settings.index'),
        ];

        foreach ($routes as $url) {
            $this->get($url)->assertOk();
        }

        // Global search & notifications
        $this->getJson(route('workspace.search', ['q' => 'Nusantara']))
            ->assertOk()
            ->assertJsonStructure(['results']);

        $this->postJson(route('notifications.read'))->assertOk();
    }

    public function test_staff_rbac_restrictions_enforced_in_backend(): void
    {
        $staff = User::query()->where('email', 'dalfa@vodatrip.id')->firstOrFail();
        $this->actingAs($staff);

        // Allowed pages for staff
        $this->get(route('dashboard'))->assertOk();
        $this->get(route('tasks.index'))->assertOk();
        $this->get(route('checklists.index'))->assertOk();
        $this->get(route('daily-reports.index'))->assertOk();
        $this->get(route('schedules.index'))->assertOk();

        // Forbidden sensitive routes
        $this->get(route('clients.index'))->assertForbidden();
        $this->get(route('leads.index'))->assertForbidden();
        $this->get(route('followups.index'))->assertForbidden();
        $this->get(route('finance.index'))->assertForbidden();
        $this->get(route('profit.index'))->assertForbidden();
        $this->get(route('receivables.index'))->assertForbidden();
        $this->get(route('crew-costs.index'))->assertForbidden();
        $this->get(route('operational-expenses.index'))->assertForbidden();
        $this->get(route('team.index'))->assertForbidden();
        $this->get(route('reports.index'))->assertForbidden();
        $this->get(route('settings.index'))->assertForbidden();

        // Staff cannot create tasks
        $this->post(route('tasks.store'), [
            'title' => 'Ilegal',
            'pic_ids' => [$staff->id],
            'priority' => 'Tinggi',
            'status' => 'Belum Dikerjakan',
            'progress_percent' => 0,
        ])->assertForbidden();
    }

    public function test_november_2026_financial_calculations_match_exact_dataset(): void
    {
        $summary = app(FinanceService::class)->summarizePeriod('2026-11');

        $this->assertSame(8, $summary['total_jobs']);
        $this->assertSame(73470000, $summary['total_revenue']);
        $this->assertSame(64470000, $summary['total_paid']);
        $this->assertSame(9000000, $summary['total_receivables']);
        $this->assertSame(31050000, $summary['total_crew_cost']);
        $this->assertSame(9635000, $summary['total_operational_cost']);
        $this->assertSame(32785000, $summary['net_profit']);
        $this->assertSame(44.62, $summary['profit_margin']);
    }

    public function test_tasks_checklist_and_daily_reports_workflows(): void
    {
        $owner = User::query()->where('email', 'ono@vodatrip.co')->firstOrFail();
        $dalfa = User::query()->where('email', 'dalfa@vodatrip.id')->firstOrFail();

        // Owner creates task for Dalfa
        $this->actingAs($owner)->post(route('tasks.store'), [
            'title' => 'Edit Highlight Gathering',
            'description' => 'Render 4K',
            'pic_ids' => [$dalfa->id],
            'priority' => 'Tinggi',
            'status' => 'Sedang Dikerjakan',
            'progress_percent' => 40,
            'due_date' => '2026-12-08',
        ])->assertRedirect();

        $task = Task::query()->where('title', 'Edit Highlight Gathering')->firstOrFail();

        // Dalfa updates status to Selesai -> completed_at saved + activity logged
        $this->actingAs($dalfa)->patch(route('tasks.status', $task), [
            'status' => 'Selesai',
        ])->assertRedirect();

        $task->refresh();
        $this->assertSame('Selesai', $task->status);
        $this->assertSame(100, $task->progress_percent);
        $this->assertNotNull($task->completed_at);

        // Checklist toggle persists for specific date without overwriting past dates
        $routine = RoutineTask::query()->where('user_id', $dalfa->id)->firstOrFail();
        $this->actingAs($dalfa)->postJson(route('checklists.toggle'), [
            'routine_task_id' => $routine->id,
            'checklist_date' => '2026-12-07',
        ])->assertOk()->assertJson(['is_completed' => true]);

        $this->assertDatabaseHas('daily_checklists', [
            'routine_task_id' => $routine->id,
            'user_id' => $dalfa->id,
            'checklist_date' => '2026-12-07 00:00:00',
            'is_completed' => true,
        ]);

        // Daily report CRUD
        $this->actingAs($dalfa)->post(route('daily-reports.store'), [
            'task_id' => $task->id,
            'report_date' => '2026-12-07',
            'task_type' => 'By Request',
            'description' => 'Selesai edit video highlight',
            'due_date' => '2026-12-08',
            'notes' => 'Uploaded',
        ])->assertRedirect();

        $report = DailyReport::query()->where('description', 'Selesai edit video highlight')->firstOrFail();
        $this->actingAs($dalfa)->put(route('daily-reports.update', $report), [
            'report_date' => '2026-12-07',
            'task_type' => 'By Request',
            'description' => 'Selesai edit video highlight v2',
            'due_date' => '2026-12-08',
            'notes' => 'Revisi final',
        ])->assertRedirect();

        $this->assertDatabaseHas('daily_reports', ['id' => $report->id, 'description' => 'Selesai edit video highlight v2']);
    }

    public function test_client_detail_lead_conversion_and_followup_workflow(): void
    {
        $owner = User::query()->where('email', 'ono@vodatrip.co')->firstOrFail();
        $this->actingAs($owner);

        $job = Job::query()->where('job_code', 'VT-2611-001')->firstOrFail();
        $this->getJson(route('clients.show', $job))
            ->assertOk()
            ->assertJsonPath('client.name', 'PT Nusantara');

        // Create lead + followup + convert to client & job without duplicate
        $this->post(route('leads.store'), [
            'name' => 'PT Maju Wisata',
            'whatsapp' => '081900001122',
            'entered_at' => '2026-12-05',
            'lead_source' => 'Instagram',
            'needs' => 'Dokumentasi gathering 100 pax',
            'estimated_amount' => '25000000',
            'pic_user_id' => $owner->id,
            'status' => 'Penawaran',
        ])->assertRedirect();

        $lead = Lead::query()->where('name', 'PT Maju Wisata')->firstOrFail();

        $this->post(route('followups.store'), [
            'lead_id' => $lead->id,
            'user_id' => $owner->id,
            'scheduled_at' => '2026-12-07 10:00:00',
            'status' => 'Follow Up',
            'notes' => 'Kirim quotation PDF',
        ])->assertRedirect();

        $fu = LeadFollowup::query()->where('lead_id', $lead->id)->firstOrFail();
        $this->post(route('followups.result', $fu), [
            'board_column' => 'Tindak lanjut selesai',
            'status' => 'Deal',
            'result' => 'Klien setuju DP minggu ini',
        ])->assertRedirect();

        $this->post(route('leads.convert', $lead), [
            'job_type' => 'Dokumentasi Gathering',
            'job_date' => '2026-12-22',
            'city' => 'Bandung',
            'transaction_amount' => '25000000',
        ])->assertRedirect();

        $lead->refresh();
        $this->assertNotNull($lead->converted_client_id);
        $this->assertNotNull($lead->converted_job_id);
        $this->assertSame(1, Client::query()->where('name', 'PT Maju Wisata')->count());
    }

    public function test_payment_overpayment_guard_crew_payout_and_operational_expense(): void
    {
        $owner = User::query()->where('email', 'ono@vodatrip.co')->firstOrFail();
        $this->actingAs($owner);

        // PT Nusantara VT-2611-001 has Rp3.000.000 remaining
        $job = Job::query()->where('job_code', 'VT-2611-001')->firstOrFail();

        // Overpayment without confirmation fails
        $this->from(route('receivables.index'))
            ->post(route('payments.store'), [
                'job_id' => $job->id,
                'payment_date' => '2026-12-07',
                'amount' => '4000000',
                'method' => 'Transfer Bank',
            ])
            ->assertRedirect(route('receivables.index'))
            ->assertSessionHasErrors('amount');

        // Exact remaining payment succeeds
        $this->post(route('payments.store'), [
            'job_id' => $job->id,
            'payment_date' => '2026-12-07',
            'amount' => '3000000',
            'method' => 'Transfer Bank',
            'payment_stage' => 'Pelunasan akhir',
        ])->assertRedirect();

        $job->refresh();
        $this->assertSame(0, $job->remainingBalance());
        $this->assertSame('Lunas', $job->paymentStatus());

        // Crew pay
        $unpaidCrew = JobCrew::query()->where('payment_status', 'Belum Dibayar')->firstOrFail();
        $this->post(route('crew-costs.pay', $unpaidCrew), [
            'paid_date' => '2026-12-07',
            'method' => 'Transfer Bank',
        ])->assertRedirect();
        $this->assertSame('Lunas', $unpaidCrew->fresh()->payment_status);

        // Operational expense create & audit correction
        $this->post(route('operational-expenses.store'), [
            'expense_date' => '2026-12-07',
            'name' => 'Beli baterai cadangan',
            'category' => 'Peralatan',
            'amount' => '450000',
        ])->assertRedirect();

        $exp = OperationalExpense::query()->where('name', 'Beli baterai cadangan')->firstOrFail();
        $this->put(route('operational-expenses.update', $exp), [
            'expense_date' => '2026-12-07',
            'name' => 'Beli baterai cadangan + charger',
            'category' => 'Peralatan',
            'amount' => '550000',
        ])->assertRedirect();

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'expense_corrected',
            'subject_id' => $exp->id,
        ]);
    }

    public function test_exports_and_excel_import_pipeline(): void
    {
        $owner = User::query()->where('email', 'ono@vodatrip.co')->firstOrFail();
        $this->actingAs($owner);

        // All 10 report types: preview, excel, pdf, print
        $reportTypes = ['clients', 'jobs', 'revenue', 'cashflow', 'profit', 'receivables', 'crew', 'operational', 'leads', 'team'];
        foreach ($reportTypes as $type) {
            $this->get(route('reports.preview', ['type' => $type]))->assertOk();
            $this->get(route('reports.print', ['type' => $type]))->assertOk();

            $xlsxResp = $this->get(route('reports.excel', ['type' => $type]));
            $xlsxResp->assertOk();
            $this->assertStringContainsString('spreadsheetml', (string) $xlsxResp->headers->get('Content-Type'));

            $pdfResp = $this->get(route('reports.pdf', ['type' => $type]));
            $pdfResp->assertOk();
            $this->assertSame('application/pdf', $pdfResp->headers->get('Content-Type'));
        }

        // Daily reports export
        $this->get(route('daily-reports.export.excel'))->assertOk();
        $this->get(route('daily-reports.export.pdf'))->assertOk();

        // Client Excel import template + preview + confirm
        $this->get(route('clients.import.template'))->assertOk();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['nama_klien', 'whatsapp', 'email', 'kota', 'jenis_pekerjaan', 'tanggal_pekerjaan', 'nominal_transaksi', 'lokasi_spesifik', 'sumber_leads', 'tipe_leads', 'rincian_kebutuhan', 'status'],
            ['PT Impor Test', '081299998888', 'impor@test.id', 'Bandung', 'Dokumentasi Event', '2026-12-29', '12000000', 'Dago', 'Instagram', 'Inbound', 'Foto & video', 'Terjadwal'],
        ]);
        $tmpFile = tempnam(sys_get_temp_dir(), 'voda_imp_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tmpFile);

        $uploaded = new UploadedFile($tmpFile, 'import.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $previewRes = $this->postJson(route('clients.import.preview'), ['file' => $uploaded]);
        $previewRes->assertOk()->assertJson([
            'valid' => true,
            'valid_count' => 1,
            'error_count' => 0,
        ]);

        $this->postJson(route('clients.import.confirm'))->assertOk()->assertJson([
            'status' => 'ok',
            'imported' => 1,
        ]);

        @unlink($tmpFile);

        $this->assertDatabaseHas('clients', ['name' => 'PT Impor Test']);
    }
}
