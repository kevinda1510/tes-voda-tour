<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\CrewMember;
use App\Models\CrewPayment;
use App\Models\Job;
use App\Models\JobCrew;
use App\Models\OperationalExpense;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use App\Services\CrewAssignmentService;
use App\Services\FinanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class WorkflowFormsTest extends TestCase
{
    use RefreshDatabase;

    public function test_finance_transaction_succeeds_when_optional_notes_are_omitted(): void
    {
        $user = $this->createAdmin();
        $job = $this->createJob('VT-2612-101');

        $this->actingAs($user)
            ->from(route('finance.index'))
            ->post(route('finance.transactions.store'), [
                'job_id' => $job->id,
                'transaction_date' => '2026-12-03',
                'type' => 'Pemasukan',
                'amount' => '250000',
            ])
            ->assertRedirect(route('finance.index'));

        $this->assertDatabaseHas('payments', [
            'job_id' => $job->id,
            'payment_stage' => 'Pembayaran',
            'amount' => 250000,
        ]);
    }

    public function test_finance_crew_transaction_pays_selected_assignment_without_overpaying(): void
    {
        $user = $this->createAdmin();
        $job = $this->createJob('VT-2612-201');
        $crewMember = CrewMember::query()->create([
            'name' => 'Kru Transaksi Keuangan',
            'default_position' => 'FG',
            'is_active' => true,
        ]);
        $assignment = JobCrew::query()->create([
            'job_id' => $job->id,
            'crew_member_id' => $crewMember->id,
            'position' => 'FG',
            'fee' => 500000,
            'assigned_date' => '2026-12-03',
            'payment_status' => 'Belum Dibayar',
        ]);

        $this->actingAs($user)
            ->from(route('finance.index'))
            ->post(route('finance.transactions.store'), [
                'job_crew_id' => $assignment->id,
                'transaction_date' => '2026-12-03',
                'type' => 'Biaya Kru',
                'amount' => '250000',
                'method' => 'Transfer Bank',
            ])
            ->assertRedirect(route('finance.index'));

        $assignment->refresh();
        $this->assertSame(250000, $assignment->paidAmount());
        $this->assertSame('Dibayar Sebagian', $assignment->payment_status);
        $this->assertDatabaseHas('crew_payments', [
            'job_crew_id' => $assignment->id,
            'amount' => 250000,
            'type' => CrewPayment::TYPE_PAYMENT,
        ]);

        $this->actingAs($user)
            ->from(route('finance.index'))
            ->post(route('finance.transactions.store'), [
                'job_crew_id' => $assignment->id,
                'transaction_date' => '2026-12-03',
                'type' => 'Biaya Kru',
                'amount' => '300000',
                'method' => 'Transfer Bank',
            ])
            ->assertSessionHasErrors('amount');

        $this->assertSame(1, CrewPayment::query()->count());
    }

    public function test_payment_succeeds_when_optional_stage_is_omitted(): void
    {
        $user = $this->createAdmin();
        $job = $this->createJob('VT-2612-102');

        $this->actingAs($user)
            ->from(route('receivables.index'))
            ->post(route('payments.store'), [
                'job_id' => $job->id,
                'payment_date' => '2026-12-03',
                'amount' => '250000',
                'method' => 'Transfer Bank',
            ])
            ->assertRedirect(route('receivables.index'));

        $this->assertDatabaseHas('payments', [
            'job_id' => $job->id,
            'payment_stage' => 'DP pertama',
            'amount' => 250000,
        ]);
    }

    public function test_receivables_modal_has_transaction_paid_remaining_and_current_payment_values(): void
    {
        $this->travelTo('2026-12-09 10:00:00');
        $user = $this->createAdmin();
        $job = $this->createJob('VT-2612-104');
        $job->update(['transaction_amount' => 1000000]);

        Payment::query()->create([
            'payment_code' => 'PAY-2612-TEST',
            'job_id' => $job->id,
            'client_id' => $job->client_id,
            'payment_date' => '2026-12-09',
            'amount' => 400000,
            'payment_stage' => 'DP pertama',
            'method' => 'Transfer Bank',
            'verification_status' => 'Terverifikasi',
            'recorded_by' => $user->id,
        ]);

        $this->actingAs($user)
            ->get(route('receivables.index', ['period' => '2026-12', 'job_id' => $job->id]))
            ->assertOk()
            ->assertSee('Nominal transaksi')
            ->assertSee('Sudah dibayar')
            ->assertSee('Sisa piutang')
            ->assertSee('Nominal pembayaran (Rp)')
            ->assertSee('600000', false)
            ->assertSee('x-model="selectedAmount"', false)
            ->assertSee('@change="syncSelectedJob()"', false);
    }

    public function test_operational_expense_is_saved_and_visible_in_its_month_after_creation(): void
    {
        $this->travelTo('2026-12-08 10:00:00');
        $user = $this->createAdmin();

        $this->actingAs($user)
            ->from(route('operational-expenses.index', ['period' => '2026-11']))
            ->post(route('operational-expenses.store'), [
                'expense_date' => now()->toDateString(),
                'name' => 'Bensin armada Desember',
                'category' => 'Transportasi',
                'amount' => '125000',
            ])
            ->assertRedirect(route('operational-expenses.index', ['period' => '2026-12']))
            ->assertSessionHas('success', 'Pengeluaran operasional berhasil dicatat.');

        $expense = OperationalExpense::query()
            ->where('name', 'Bensin armada Desember')
            ->firstOrFail();

        $this->assertModelExists($expense);
        $this->assertSame('2026-12-08', $expense->expense_date->toDateString());
        $this->assertSame(125000, $expense->amount);
        $this->assertSame('Transportasi', $expense->category);

        $this->get(route('operational-expenses.index'))
            ->assertOk()
            ->assertSee('Bensin armada Desember')
            ->assertSee('Desember 2026');
    }

    public function test_crew_cost_is_saved_and_visible_in_its_month_after_creation(): void
    {
        $this->travelTo('2026-12-08 10:00:00');
        $user = $this->createAdmin();
        $job = $this->createJob('VT-2612-103');

        $this->actingAs($user)
            ->from(route('crew-costs.index', ['period' => '2026-11']))
            ->post(route('crew-costs.store'), [
                'job_id' => $job->id,
                'crew_name' => 'Kru Contoh Desember',
                'position' => 'FG',
                'assigned_date' => now()->toDateString(),
                'fee' => '350000',
                'payment_status' => 'Belum Dibayar',
            ])
            ->assertRedirect(route('crew-costs.index', ['period' => '2026-12']))
            ->assertSessionHas('success', 'Biaya kru berhasil ditambahkan.');

        $crewMember = CrewMember::query()
            ->where('name', 'Kru Contoh Desember')
            ->firstOrFail();

        $assignment = JobCrew::query()
            ->where('job_id', $job->id)
            ->where('crew_member_id', $crewMember->id)
            ->firstOrFail();

        $this->assertModelExists($assignment);
        $this->assertSame('2026-12-08', $assignment->assigned_date->toDateString());
        $this->assertSame(350000, $assignment->fee);
        $this->assertSame('Belum Dibayar', $assignment->payment_status);
        $this->assertSame(0, $assignment->crewPayments()->count());

        $this->get(route('crew-costs.index'))
            ->assertOk()
            ->assertSee('Kru Contoh Desember')
            ->assertSee('Desember 2026');
    }

    public function test_crew_cost_pay_route_records_a_partial_payment(): void
    {
        $user = $this->createAdmin();
        $assignment = $this->createCrewAssignment('Crew Partial Payment');

        $this->actingAs($user)
            ->from(route('crew-costs.index', ['period' => '2026-12']))
            ->post(route('crew-costs.pay', $assignment), [
                'amount' => '200000',
                'paid_date' => '2026-12-12',
                'method' => 'Transfer Bank',
                'notes' => 'Pembayaran tahap pertama',
            ])
            ->assertRedirect(route('crew-costs.index', ['period' => '2026-12']))
            ->assertSessionHas('success', 'Pembayaran kru berhasil dicatat.');

        $assignment->refresh();
        $this->assertSame('Dibayar Sebagian', $assignment->payment_status);
        $this->assertSame(200000, $assignment->paidAmount());
        $this->assertDatabaseHas('crew_payments', [
            'job_crew_id' => $assignment->id,
            'amount' => 200000,
            'type' => CrewPayment::TYPE_PAYMENT,
            'notes' => 'Pembayaran tahap pertama',
        ]);
    }

    public function test_crew_cost_refund_route_records_refund_and_reduces_net_paid(): void
    {
        $user = $this->createAdmin();
        $assignment = $this->createCrewAssignment('Crew Refund');
        $assignment->crewPayments()->create([
            'amount' => 400000,
            'paid_date' => '2026-12-11',
            'method' => 'Transfer Bank',
            'type' => CrewPayment::TYPE_PAYMENT,
            'recorded_by' => $user->id,
        ]);

        $this->actingAs($user)
            ->from(route('crew-costs.index', ['period' => '2026-12']))
            ->post(route('crew-costs.refund', $assignment), [
                'amount' => '100000',
                'paid_date' => '2026-12-12',
                'method' => 'Transfer Bank',
                'notes' => 'Pengembalian sebagian',
            ])
            ->assertRedirect(route('crew-costs.index', ['period' => '2026-12']))
            ->assertSessionHas('success', 'Refund kru berhasil dicatat.');

        $assignment->refresh();
        $this->assertSame(300000, $assignment->paidAmount());
        $this->assertSame('Dibayar Sebagian', $assignment->payment_status);
        $this->assertDatabaseHas('crew_payments', [
            'job_crew_id' => $assignment->id,
            'amount' => 100000,
            'type' => CrewPayment::TYPE_REFUND,
            'notes' => 'Pengembalian sebagian',
        ]);
    }

    public function test_crew_cost_fee_update_preserves_ledger_and_rejects_fee_below_paid_amount(): void
    {
        $user = $this->createAdmin();
        $assignment = $this->createCrewAssignment('Crew Fee Update');
        $assignment->crewPayments()->create([
            'amount' => 200000,
            'paid_date' => '2026-12-11',
            'method' => 'Transfer Bank',
            'type' => CrewPayment::TYPE_PAYMENT,
            'recorded_by' => $user->id,
        ]);

        $this->actingAs($user)
            ->put(route('crew-costs.update', $assignment), ['fee' => '600000'])
            ->assertRedirect()
            ->assertSessionHas('success', 'Honor kru berhasil diperbarui.');

        $assignment->refresh();
        $this->assertSame(600000, $assignment->fee);
        $this->assertSame('manual', $assignment->fee_source);
        $this->assertSame(200000, $assignment->paidAmount());

        $this->actingAs($user)
            ->put(route('crew-costs.update', $assignment), ['fee' => '100000'])
            ->assertSessionHasErrors('fee');

        $this->assertSame(600000, $assignment->fresh()->fee);
    }

    public function test_crew_assignment_with_payment_history_cannot_be_deleted(): void
    {
        $user = $this->createAdmin();
        $assignment = $this->createCrewAssignment('Crew Has History');
        $assignment->crewPayments()->create([
            'amount' => 100000,
            'paid_date' => '2026-12-11',
            'method' => 'Transfer Bank',
            'type' => CrewPayment::TYPE_PAYMENT,
            'recorded_by' => $user->id,
        ]);

        $this->actingAs($user)
            ->delete(route('crew-costs.destroy', $assignment))
            ->assertSessionHasErrors('job_crew');

        $this->assertModelExists($assignment);
        $this->assertDatabaseHas('crew_payments', [
            'job_crew_id' => $assignment->id,
            'amount' => 100000,
            'type' => CrewPayment::TYPE_PAYMENT,
        ]);
    }

    public function test_finance_and_crew_reports_use_job_date_net_ledger_and_exclude_cancelled_crew_costs(): void
    {
        $this->travelTo('2026-12-01 10:00:00');
        $user = $this->createAdmin();
        $novemberJob = $this->createJob('VT-RPT-001');
        $novemberJob->update(['job_date' => '2026-11-30']);
        $decemberJob = $this->createJob('VT-RPT-002');
        $decemberJob->update(['job_date' => '2026-12-01']);
        $cancelledJob = $this->createJob('VT-RPT-003');
        $cancelledJob->update(['job_date' => '2026-11-15', 'status' => 'Dibatalkan']);

        $novemberAssignment = $this->createAssignmentForJob($novemberJob, 'Kru Aktif November', 1_000_000, '2026-10-01');
        $this->createAssignmentForJob($decemberJob, 'Kru Pekerjaan Desember', 200_000, '2026-11-30');
        $cancelledAssignment = $this->createAssignmentForJob($cancelledJob, 'Kru Batal November', 300_000, '2026-11-15');

        $service = app(CrewAssignmentService::class);
        $service->pay($novemberAssignment, 600_000, '2026-11-30', 'Transfer Bank', null, null, $user);
        $service->refund($novemberAssignment, 100_000, '2026-11-30', 'Transfer Bank', null, 'Refund parsial', $user);
        $service->pay($cancelledAssignment, 100_000, '2026-11-15', 'Transfer Bank', null, null, $user);

        $summary = app(FinanceService::class)->summarizePeriod('2026-11');

        $this->assertSame(1_000_000, $summary['total_crew_cost']);
        $this->assertSame(500_000, $summary['paid_crew_cost']);
        $this->assertSame(500_000, $summary['unpaid_crew_cost']);
        $this->assertSame(600_000, $summary['cash_outflow']);

        $this->actingAs($user)
            ->get(route('reports.preview', ['type' => 'crew', 'period' => '2026-11']))
            ->assertOk()
            ->assertSee('Kru Aktif November')
            ->assertSee('Rp1.000.000')
            ->assertSee('Rp500.000')
            ->assertDontSee('Kru Pekerjaan Desember')
            ->assertDontSee('Kru Batal November');

        $this->get(route('reports.preview', ['type' => 'cashflow', 'period' => '2026-11']))
            ->assertOk()
            ->assertSee('Refund Kru')
            ->assertSee('Rp100.000');
    }

    public function test_crew_reconciliation_reports_without_changes_and_fix_recalculates_status(): void
    {
        $user = $this->createAdmin();
        $assignment = $this->createCrewAssignment('Crew Reconciliation');
        $assignment->crewPayments()->create([
            'amount' => 200000,
            'paid_date' => '2026-12-11',
            'method' => 'Transfer Bank',
            'type' => CrewPayment::TYPE_PAYMENT,
            'recorded_by' => $user->id,
        ]);
        $assignment->update([
            'payment_status' => 'Lunas',
            'paid_at' => '2026-12-11 12:00:00',
        ]);

        $reportExitCode = Artisan::call('crew:reconcile');

        $this->assertSame(0, $reportExitCode);
        $this->assertStringContainsString('nilai ledger bersih Rp200.000 tidak sama dengan honor Rp500.000', Artisan::output());
        $this->assertSame('Lunas', $assignment->fresh()->payment_status);
        $this->assertNotNull($assignment->fresh()->paid_at);

        $fixExitCode = Artisan::call('crew:reconcile', ['--fix' => true]);

        $this->assertSame(0, $fixExitCode);
        $this->assertSame('Dibayar Sebagian', $assignment->fresh()->payment_status);
        $this->assertNull($assignment->fresh()->paid_at);
    }

    public function test_admin_can_delete_an_operational_expense_and_audit_the_action(): void
    {
        $user = $this->createAdmin();
        $expense = OperationalExpense::query()->create([
            'expense_code' => 'EXP-2612-9901',
            'expense_date' => '2026-12-08',
            'name' => 'Biaya parkir event',
            'category' => 'Transportasi',
            'amount' => 25000,
            'recorded_by' => $user->id,
        ]);

        $this->actingAs($user)
            ->get(route('operational-expenses.index', ['period' => '2026-12']))
            ->assertOk()
            ->assertSee(route('operational-expenses.destroy', $expense), false)
            ->assertSee('Hapus catatan pengeluaran ini?');

        $this->actingAs($user)
            ->from(route('operational-expenses.index', ['period' => '2026-12']))
            ->delete(route('operational-expenses.destroy', $expense))
            ->assertRedirect(route('operational-expenses.index', ['period' => '2026-12']))
            ->assertSessionHas('success', 'Catatan pengeluaran dihapus.');

        $this->assertSoftDeleted('operational_expenses', ['id' => $expense->id]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'expense_deleted',
            'subject_type' => OperationalExpense::class,
            'subject_id' => $expense->id,
        ]);
    }

    public function test_schedule_page_directs_users_to_client_database_for_job_dates(): void
    {
        $user = $this->createAdmin();

        $this->actingAs($user)
            ->get(route('schedules.index'))
            ->assertOk()
            ->assertSee('Tanggal pekerjaan diatur dari menu Database Klien.')
            ->assertDontSee('Jadwalkan pekerjaan');
    }

    public function test_schedule_readiness_alert_only_counts_jobs_without_crew_plotting(): void
    {
        $this->travelTo('2026-12-09 10:00:00');
        $user = $this->createAdmin();

        $this->createJob('VT-2612-110');
        $this->createJob('VT-2612-111')->update(['preparation_status' => 'Selesai']);
        $this->createJob('VT-2612-112')->update(['preparation_status' => 'Semua Siap']);
        $this->createJob('VT-2612-113')->update(['preparation_status' => 'Dibatalkan']);

        $this->actingAs($user)
            ->get(route('schedules.index', ['view' => 'month', 'date' => '2026-12-10']))
            ->assertOk()
            ->assertSee('1 Pekerjaan Belum Sepenuhnya Siap');
    }

    public function test_jobs_cannot_be_created_from_schedule_page(): void
    {
        $user = $this->createAdmin();

        $this->actingAs($user)
            ->post('/jadwal-pekerjaan')
            ->assertMethodNotAllowed();
    }

    public function test_team_member_creation_requires_an_initial_password(): void
    {
        $user = $this->createAdmin();

        $this->actingAs($user)
            ->from(route('team.index'))
            ->post(route('team.store'), [
                'name' => 'Anggota Tim Baru',
                'email' => 'anggota@example.test',
                'role_id' => $user->role_id,
            ])
            ->assertRedirect(route('team.index'))
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', [
            'email' => 'anggota@example.test',
        ]);
    }

    private function createAdmin(): User
    {
        $role = Role::query()->create([
            'slug' => 'admin',
            'name' => 'Administrator',
        ]);

        return User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);
    }

    private function createJob(string $jobCode): Job
    {
        $client = Client::query()->create([
            'client_code' => 'CL-'.substr($jobCode, -3),
            'name' => 'Klien '.$jobCode,
        ]);

        return Job::query()->create([
            'job_code' => $jobCode,
            'client_id' => $client->id,
            'title' => 'Pekerjaan '.$jobCode,
            'job_type' => 'Dokumentasi Gathering',
            'job_date' => '2026-12-10',
            'transaction_amount' => 1000000,
            'status' => 'Terjadwal',
            'preparation_status' => 'Belum Ploting Kru',
        ]);
    }

    private function createCrewAssignment(string $crewName): JobCrew
    {
        $crewMember = CrewMember::query()->create([
            'name' => $crewName,
            'default_position' => 'FG',
            'is_active' => true,
        ]);

        return JobCrew::query()->create([
            'job_id' => $this->createJob('VT-'.fake()->unique()->numerify('######'))->id,
            'crew_member_id' => $crewMember->id,
            'position' => 'FG',
            'fee' => 500000,
            'assigned_date' => '2026-12-10',
            'payment_status' => 'Belum Dibayar',
        ]);
    }

    private function createAssignmentForJob(Job $job, string $crewName, int $fee, string $assignedDate): JobCrew
    {
        $crewMember = CrewMember::query()->create([
            'name' => $crewName,
            'default_position' => 'FG',
            'is_active' => true,
        ]);

        return JobCrew::query()->create([
            'job_id' => $job->id,
            'crew_member_id' => $crewMember->id,
            'position' => 'FG',
            'fee' => $fee,
            'assigned_date' => $assignedDate,
            'payment_status' => 'Belum Dibayar',
        ]);
    }
}
