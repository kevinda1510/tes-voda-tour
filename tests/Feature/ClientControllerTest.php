<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\CrewMember;
use App\Models\Job;
use App\Models\JobCrew;
use App\Models\OperationalExpense;
use App\Models\Payment;
use App\Models\Role;
use App\Models\User;
use App\Services\FinanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_adding_job_from_dashboard_redirects_to_job_period_and_increases_total(): void
    {
        $this->travelTo('2026-12-09 10:00:00');
        $role = Role::query()->create([
            'slug' => 'admin',
            'name' => 'Administrator',
        ]);
        $user = User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->from(route('dashboard'))
            ->post(route('clients.store'), [
                'name' => 'Klien Desember',
                'job_type' => 'Dokumentasi Gathering',
                'job_date' => '2026-12-10',
                'transaction_amount' => '18000000',
                'status' => 'Nunggu DP',
            ])
            ->assertRedirect(route('dashboard', ['period' => '2026-12']))
            ->assertSessionHas('success', 'Data klien & pekerjaan berhasil disimpan.');

        $summary = app(FinanceService::class)->summarizePeriod('2026-12');

        $this->assertSame(1, $summary['total_jobs']);

        $this->get(route('dashboard', ['period' => '2026-12']))
            ->assertOk()
            ->assertSee('1', false)
            ->assertSee('Klien Desember');
    }

    public function test_client_job_uses_client_name_when_optional_title_is_omitted(): void
    {
        $role = Role::query()->create([
            'slug' => 'admin',
            'name' => 'Administrator',
        ]);
        $user = User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)
            ->from(route('clients.index'))
            ->post(route('clients.store'), [
                'name' => 'Klien Tanpa Judul',
                'job_type' => 'Dokumentasi Gathering',
                'job_date' => '2026-12-10',
                'transaction_amount' => '18000000',
                'status' => 'Nunggu DP',
            ]);

        $response->assertRedirect(route('clients.index', ['period' => '2026-12']));

        $client = Client::query()->where('name', 'Klien Tanpa Judul')->firstOrFail();
        $this->assertDatabaseHas('jobs', [
            'client_id' => $client->id,
            'title' => 'Klien Tanpa Judul',
            'preparation_status' => 'Belum Ploting Kru',
        ]);

        $this->get(route('schedules.index', ['view' => 'day', 'date' => '2026-12-10']))
            ->assertOk()
            ->assertSee('Klien Tanpa Judul');
    }

    public function test_adding_client_from_client_page_redirects_to_job_period_and_displays_client(): void
    {
        $this->travelTo('2026-12-09 10:00:00');
        $role = Role::query()->create([
            'slug' => 'admin',
            'name' => 'Administrator',
        ]);
        $user = User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->from(route('clients.index'))
            ->post(route('clients.store'), [
                'name' => 'Klien Baru Desember',
                'job_type' => 'Dokumentasi Gathering',
                'job_date' => '2026-12-10',
                'transaction_amount' => '18000000',
                'status' => 'Nunggu DP',
            ])
            ->assertRedirect(route('clients.index', ['period' => '2026-12']))
            ->assertSessionHas('success', 'Data klien & pekerjaan berhasil disimpan.');

        $this->get(route('clients.index', ['period' => '2026-12']))
            ->assertOk()
            ->assertSee('Klien Baru Desember');
    }

    public function test_owner_navigation_hides_cost_menus_but_keeps_cost_columns_in_client_table(): void
    {
        $role = Role::query()->create([
            'slug' => 'admin',
            'name' => 'Owner',
        ]);
        $user = User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('clients.index'))
            ->assertOk()
            ->assertDontSee(route('crew-costs.index'), false)
            ->assertDontSee(route('operational-expenses.index'), false)
            ->assertDontSee('Biaya Kru')
            ->assertDontSee('Biaya Operasional')
            ->assertSee('Biaya kru')
            ->assertSee('Biaya lain-lain');
    }

    public function test_client_jobs_can_be_filtered_by_exact_date_and_cancelled_status(): void
    {
        $role = Role::query()->create([
            'slug' => 'admin',
            'name' => 'Administrator',
        ]);
        $user = User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);
        $cancelledClient = Client::query()->create([
            'client_code' => 'CL-FILTER-CANCELLED',
            'name' => 'Klien Filter Dibatalkan',
        ]);
        $cancelledJob = Job::query()->create([
            'job_code' => 'VT-FILTER-CANCELLED',
            'client_id' => $cancelledClient->id,
            'title' => 'Pekerjaan Dibatalkan',
            'job_type' => 'Dokumentasi Gathering',
            'job_date' => '2026-11-15',
            'transaction_amount' => 10000000,
            'status' => 'Dibatalkan',
        ]);
        $activeClient = Client::query()->create([
            'client_code' => 'CL-FILTER-ACTIVE',
            'name' => 'Klien Filter Aktif',
        ]);
        Job::query()->create([
            'job_code' => 'VT-FILTER-ACTIVE',
            'client_id' => $activeClient->id,
            'title' => 'Pekerjaan Aktif',
            'job_type' => 'Dokumentasi Gathering',
            'job_date' => '2026-11-15',
            'transaction_amount' => 10000000,
            'status' => 'Terjadwal',
        ]);
        $otherDateClient = Client::query()->create([
            'client_code' => 'CL-FILTER-OTHER-DATE',
            'name' => 'Klien Filter Tanggal Lain',
        ]);
        Job::query()->create([
            'job_code' => 'VT-FILTER-OTHER-DATE',
            'client_id' => $otherDateClient->id,
            'title' => 'Pekerjaan Tanggal Lain',
            'job_type' => 'Dokumentasi Gathering',
            'job_date' => '2026-11-16',
            'transaction_amount' => 10000000,
            'status' => 'Dibatalkan',
        ]);

        $this->actingAs($user)
            ->get(route('clients.index', [
                'period' => '2026-12',
                'job_date' => '2026-11-15',
                'status' => 'Dibatalkan',
            ]))
            ->assertOk()
            ->assertSee($cancelledJob->job_code)
            ->assertDontSee('VT-FILTER-ACTIVE')
            ->assertDontSee('VT-FILTER-OTHER-DATE')
            ->assertSee('name="job_date" value="2026-11-15"', false)
            ->assertSee('value="Dibatalkan" selected', false);
    }

    public function test_non_owner_with_finance_permission_keeps_cost_navigation_menus(): void
    {
        $role = Role::query()->create([
            'slug' => 'manager',
            'name' => 'Manager',
            'permissions' => ['finance.view' => true],
        ]);
        $user = User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('crew-costs.index'), false)
            ->assertSee(route('operational-expenses.index'), false);
    }

    public function test_crew_names_are_saved_from_text_and_whatsapp_is_rendered_as_full_link(): void
    {
        $this->travelTo('2026-12-09 10:00:00');
        $role = Role::query()->create([
            'slug' => 'admin',
            'name' => 'Administrator',
        ]);
        $user = User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->post(route('clients.store'), [
                'name' => 'Klien WhatsApp',
                'whatsapp' => '081234567890',
                'job_type' => 'Dokumentasi Gathering',
                'job_date' => '2026-12-10',
                'transaction_amount' => '18000000',
                'status' => 'Nunggu DP',
                'crew_names' => 'Fadly, Adinda',
            ])
            ->assertRedirect(route('clients.index', ['period' => '2026-12']));

        $job = Job::query()->whereHas('client', fn ($query) => $query->where('name', 'Klien WhatsApp'))->firstOrFail();

        $this->assertSame(2, JobCrew::query()->where('job_id', $job->id)->count());

        $this->get(route('clients.index', ['period' => '2026-12']))
            ->assertOk()
            ->assertSee('081234567890')
            ->assertSee('https://wa.me/6281234567890', false)
            ->assertSee(':href="detailData.client?.whatsapp_url"', false)
            ->assertSee('Hubungi klien melalui WhatsApp');

        $this->get(route('clients.show', $job))
            ->assertOk()
            ->assertJsonPath('client.whatsapp_url', 'https://wa.me/6281234567890');
    }

    public function test_initial_paid_amount_is_saved_and_updates_remaining_balance(): void
    {
        $this->travelTo('2026-12-09 10:00:00');
        $role = Role::query()->create([
            'slug' => 'admin',
            'name' => 'Administrator',
        ]);
        $user = User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->post(route('clients.store'), [
                'name' => 'Klien Dengan DP',
                'job_type' => 'Dokumentasi Gathering',
                'job_date' => '2026-12-10',
                'transaction_amount' => '18000000',
                'paid_amount' => '5000000',
                'status' => 'Nunggu DP',
            ])
            ->assertRedirect(route('clients.index', ['period' => '2026-12']));

        $job = Job::query()->whereHas('client', fn ($query) => $query->where('name', 'Klien Dengan DP'))->firstOrFail();

        $this->assertSame(5000000, $job->totalPaid());
        $this->assertSame(13000000, $job->remainingBalance());
        $this->assertDatabaseHas('payments', [
            'job_id' => $job->id,
            'amount' => 5000000,
            'payment_stage' => 'DP pertama',
            'verification_status' => 'Terverifikasi',
        ]);
    }

    public function test_client_costs_are_saved_and_linked_to_crew_and_operational_expenses(): void
    {
        $this->travelTo('2026-12-09 10:00:00');
        $role = Role::query()->create([
            'slug' => 'admin',
            'name' => 'Administrator',
        ]);
        $user = User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->post(route('clients.store'), [
                'name' => 'Klien Biaya',
                'job_type' => 'Dokumentasi Gathering',
                'job_date' => '2026-12-10',
                'transaction_amount' => '18000000',
                'crew_names' => 'Fadly, Adinda',
                'crew_cost' => '3000000',
                'operational_cost' => '750000',
                'status' => 'Nunggu DP',
            ])
            ->assertRedirect(route('clients.index', ['period' => '2026-12']));

        $job = Job::query()->whereHas('client', fn ($query) => $query->where('name', 'Klien Biaya'))->firstOrFail();

        $this->assertSame(3000000, $job->totalCrewCost());
        $this->assertSame(750000, $job->totalOperationalCost());
        $this->assertDatabaseHas('operational_expenses', [
            'job_id' => $job->id,
            'client_id' => $job->client_id,
            'amount' => 750000,
        ]);

        $this->get(route('crew-costs.index', ['period' => '2026-12']))
            ->assertOk()
            ->assertSee('Rp3.000.000');

        $this->get(route('operational-expenses.index', ['period' => '2026-12']))
            ->assertOk()
            ->assertSee('Rp750.000');
    }

    public function test_cancelled_job_keeps_paid_amount_in_revenue_has_no_receivable_and_shows_overall_profit(): void
    {
        $role = Role::query()->create([
            'slug' => 'admin',
            'name' => 'Administrator',
        ]);
        $user = User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);
        $client = Client::query()->create([
            'client_code' => 'CL-CANCEL-001',
            'name' => 'Klien Batal',
        ]);
        $job = Job::query()->create([
            'job_code' => 'VT-CANCEL-001',
            'client_id' => $client->id,
            'title' => 'Klien Batal',
            'job_type' => 'Dokumentasi Gathering',
            'job_date' => '2026-12-10',
            'transaction_amount' => 1000000,
            'status' => 'Dibatalkan',
            'preparation_status' => 'Belum Ploting Kru',
        ]);
        Payment::query()->create([
            'payment_code' => 'PAY-CANCEL-001',
            'job_id' => $job->id,
            'client_id' => $client->id,
            'payment_date' => '2026-12-10',
            'amount' => 500000,
            'payment_stage' => 'DP pertama',
            'method' => 'Transfer Bank',
            'verification_status' => 'Terverifikasi',
            'recorded_by' => $user->id,
        ]);

        $crew = CrewMember::query()->create([
            'name' => 'Kru Pembatalan',
            'default_position' => 'FG',
            'is_active' => true,
        ]);
        JobCrew::query()->create([
            'job_id' => $job->id,
            'crew_member_id' => $crew->id,
            'position' => 'FG',
            'fee' => 100000,
            'assigned_date' => '2026-12-10',
            'payment_status' => 'Belum Dibayar',
        ]);
        OperationalExpense::query()->create([
            'expense_code' => 'EXP-CANCEL-001',
            'job_id' => $job->id,
            'client_id' => $client->id,
            'expense_date' => '2026-12-10',
            'name' => 'Biaya pembatalan',
            'category' => 'Operasional Lainnya',
            'amount' => 50000,
            'recorded_by' => $user->id,
        ]);

        $this->assertSame(500000, $job->totalPaid());
        $this->assertSame(0, $job->remainingBalance());
        $this->assertSame(500000, $job->effectiveRevenue());
        $this->assertSame(350000, $job->netProfit());

        $summary = app(FinanceService::class)->summarizePeriod('2026-12');
        $this->assertSame(500000, $summary['total_revenue']);
        $this->assertSame(500000, $summary['total_paid']);
        $this->assertSame(0, $summary['total_receivables']);

        $this->actingAs($user)
            ->get(route('clients.index', ['period' => '2026-12', 'tab' => 'all']))
            ->assertOk()
            ->assertSee('Klien Batal')
            ->assertSee('Rp500.000')
            ->assertSee('Rp350.000')
            ->assertSee('bg-rose-50', false)
            ->assertSee('Rp0', false);
    }

    public function test_quick_client_job_status_update_persists_status_and_history(): void
    {
        $role = Role::query()->create([
            'slug' => 'admin',
            'name' => 'Administrator',
        ]);
        $user = User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);
        $client = Client::query()->create([
            'client_code' => 'CL-QUICK-STATUS-001',
            'name' => 'Klien Status Cepat',
        ]);
        $job = Job::query()->create([
            'job_code' => 'VT-QUICK-STATUS-001',
            'client_id' => $client->id,
            'title' => 'Klien Status Cepat',
            'job_type' => 'Dokumentasi Gathering',
            'job_date' => '2026-12-10',
            'transaction_amount' => 10000000,
            'status' => 'Terjadwal',
            'preparation_status' => 'Belum Ploting Kru',
        ]);

        $response = $this->actingAs($user)
            ->from(route('clients.index'))
            ->patch(route('clients.status', $job), [
                'status' => 'Berjalan',
            ]);

        $response->assertRedirect(route('clients.index'))
            ->assertSessionHas('success', 'Status pekerjaan berhasil diperbarui.');
        $this->assertDatabaseHas('jobs', [
            'id' => $job->id,
            'status' => 'Berjalan',
            'preparation_status' => 'Belum Ploting Kru',
        ]);
        $this->assertDatabaseHas('job_status_histories', [
            'job_id' => $job->id,
            'user_id' => $user->id,
            'from_status' => 'Terjadwal',
            'to_status' => 'Berjalan',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'client_job_status_updated',
            'subject_type' => Job::class,
            'subject_id' => $job->id,
        ]);
    }

    public function test_quick_preparation_status_update_preserves_job_status(): void
    {
        $role = Role::query()->create([
            'slug' => 'admin',
            'name' => 'Administrator',
        ]);
        $user = User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);
        $client = Client::query()->create([
            'client_code' => 'CL-QUICK-PREP-001',
            'name' => 'Klien Persiapan Cepat',
        ]);
        $job = Job::query()->create([
            'job_code' => 'VT-QUICK-PREP-001',
            'client_id' => $client->id,
            'title' => 'Klien Persiapan Cepat',
            'job_type' => 'Dokumentasi Gathering',
            'job_date' => '2026-12-10',
            'transaction_amount' => 10000000,
            'status' => 'Berjalan',
            'preparation_status' => 'Belum Ploting Kru',
        ]);

        $response = $this->actingAs($user)
            ->from(route('clients.index'))
            ->patch(route('clients.status', $job), [
                'preparation_status' => 'Semua Siap',
            ]);

        $response->assertRedirect(route('clients.index'))
            ->assertSessionHas('success', 'Status pekerjaan berhasil diperbarui.');
        $this->assertDatabaseHas('jobs', [
            'id' => $job->id,
            'status' => 'Berjalan',
            'preparation_status' => 'Semua Siap',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'client_job_status_updated',
            'subject_type' => Job::class,
            'subject_id' => $job->id,
        ]);
        $this->assertDatabaseMissing('job_status_histories', [
            'job_id' => $job->id,
        ]);
    }

    public function test_user_without_client_management_permission_cannot_quick_update_job_status(): void
    {
        $role = Role::query()->create([
            'slug' => 'manager',
            'name' => 'Manager',
            'permissions' => [],
        ]);
        $user = User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);
        $client = Client::query()->create([
            'client_code' => 'CL-QUICK-FORBIDDEN-001',
            'name' => 'Klien Tanpa Izin',
        ]);
        $job = Job::query()->create([
            'job_code' => 'VT-QUICK-FORBIDDEN-001',
            'client_id' => $client->id,
            'title' => 'Klien Tanpa Izin',
            'job_type' => 'Dokumentasi Gathering',
            'job_date' => '2026-12-10',
            'transaction_amount' => 10000000,
            'status' => 'Terjadwal',
            'preparation_status' => 'Belum Ploting Kru',
        ]);

        $this->actingAs($user)
            ->patch(route('clients.status', $job), [
                'status' => 'Berjalan',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('jobs', [
            'id' => $job->id,
            'status' => 'Terjadwal',
        ]);
    }

    public function test_quick_client_status_does_not_allow_cancellation_without_a_reason(): void
    {
        $role = Role::query()->create([
            'slug' => 'admin',
            'name' => 'Administrator',
        ]);
        $user = User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);
        $client = Client::query()->create([
            'client_code' => 'CL-QUICK-CANCEL-001',
            'name' => 'Klien Batal Cepat',
        ]);
        $job = Job::query()->create([
            'job_code' => 'VT-QUICK-CANCEL-001',
            'client_id' => $client->id,
            'title' => 'Klien Batal Cepat',
            'job_type' => 'Dokumentasi Gathering',
            'job_date' => '2026-12-10',
            'transaction_amount' => 10000000,
            'status' => 'Terjadwal',
            'preparation_status' => 'Belum Ploting Kru',
        ]);

        $this->actingAs($user)
            ->from(route('clients.index'))
            ->patch(route('clients.status', $job), [
                'status' => 'Dibatalkan',
            ])
            ->assertRedirect(route('clients.index'))
            ->assertSessionHasErrors('cancellation_reason');

        $this->assertDatabaseHas('jobs', [
            'id' => $job->id,
            'status' => 'Terjadwal',
        ]);
        $this->assertDatabaseMissing('activity_logs', [
            'action' => 'client_job_status_updated',
            'subject_id' => $job->id,
        ]);
    }

    public function test_quick_client_status_can_be_cancelled_with_a_reason(): void
    {
        $role = Role::query()->create([
            'slug' => 'admin',
            'name' => 'Administrator',
        ]);
        $user = User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);
        $client = Client::query()->create([
            'client_code' => 'CL-QUICK-CANCEL-002',
            'name' => 'Klien Pembatalan Valid',
        ]);
        $job = Job::query()->create([
            'job_code' => 'VT-QUICK-CANCEL-002',
            'client_id' => $client->id,
            'title' => 'Klien Pembatalan Valid',
            'job_type' => 'Dokumentasi Gathering',
            'job_date' => '2026-12-10',
            'transaction_amount' => 10000000,
            'status' => 'Terjadwal',
            'preparation_status' => 'Belum Ploting Kru',
        ]);

        $response = $this->actingAs($user)
            ->from(route('clients.index'))
            ->patch(route('clients.status', $job), [
                'status' => 'Dibatalkan',
                'cancellation_reason' => 'Klien membatalkan acara.',
            ]);

        $response->assertRedirect(route('clients.index'))
            ->assertSessionHas('success', 'Status pekerjaan berhasil diperbarui.');
        $this->assertDatabaseHas('jobs', [
            'id' => $job->id,
            'status' => 'Dibatalkan',
            'cancellation_reason' => 'Klien membatalkan acara.',
        ]);
        $this->assertDatabaseHas('job_status_histories', [
            'job_id' => $job->id,
            'from_status' => 'Terjadwal',
            'to_status' => 'Dibatalkan',
            'notes' => 'Klien membatalkan acara.',
        ]);
    }

    public function test_quick_status_can_reopen_cancelled_job_and_clears_cancellation_reason(): void
    {
        $role = Role::query()->create([
            'slug' => 'admin',
            'name' => 'Administrator',
        ]);
        $user = User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);
        $client = Client::query()->create([
            'client_code' => 'CL-QUICK-REOPEN-001',
            'name' => 'Klien Dibuka Kembali',
        ]);
        $job = Job::query()->create([
            'job_code' => 'VT-QUICK-REOPEN-001',
            'client_id' => $client->id,
            'title' => 'Klien Dibuka Kembali',
            'job_type' => 'Dokumentasi Gathering',
            'job_date' => '2026-12-10',
            'transaction_amount' => 10000000,
            'status' => 'Dibatalkan',
            'preparation_status' => 'Dibatalkan',
            'cancellation_reason' => 'Klien membatalkan acara.',
        ]);

        $this->actingAs($user)
            ->from(route('clients.index'))
            ->patch(route('clients.status', $job), [
                'status' => 'Terjadwal',
            ])
            ->assertRedirect(route('clients.index'));

        $this->assertDatabaseHas('jobs', [
            'id' => $job->id,
            'status' => 'Terjadwal',
            'cancellation_reason' => null,
        ]);
        $this->assertDatabaseHas('job_status_histories', [
            'job_id' => $job->id,
            'from_status' => 'Dibatalkan',
            'to_status' => 'Terjadwal',
        ]);
    }

    public function test_edit_client_updates_paid_amount_and_status_dropdown_is_available(): void
    {
        $role = Role::query()->create([
            'slug' => 'admin',
            'name' => 'Administrator',
        ]);
        $user = User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);
        $client = Client::query()->create([
            'client_code' => 'CL-EDIT-001',
            'name' => 'Klien Edit',
        ]);
        $job = Job::query()->create([
            'job_code' => 'VT-EDIT-001',
            'client_id' => $client->id,
            'title' => 'Klien Edit',
            'job_type' => 'Dokumentasi Gathering',
            'job_date' => '2026-12-10',
            'transaction_amount' => 18000000,
            'status' => 'Nunggu DP',
            'preparation_status' => 'Belum Ploting Kru',
        ]);

        $this->actingAs($user)
            ->put(route('clients.update', $job), [
                'name' => 'Klien Edit',
                'job_type' => 'Dokumentasi Gathering',
                'job_date' => '2026-12-10',
                'transaction_amount' => '18000000',
                'paid_amount' => '7000000',
                'status' => 'Berjalan',
                'preparation_status' => 'Belum Ploting Kru',
            ])
            ->assertRedirect();

        $job->refresh();

        $this->assertSame('Berjalan', $job->status);
        $this->assertSame('Belum Ploting Kru', $job->preparation_status);
        $this->assertSame(7000000, $job->totalPaid());
        $this->assertSame(11000000, $job->remainingBalance());

        $this->get(route('clients.index', ['period' => '2026-12']))
            ->assertOk()
            ->assertSee('name="paid_amount"', false)
            ->assertSee('name="status"', false)
            ->assertSee('Aksi')
            ->assertSee('aria-label="Status pekerjaan VT-EDIT-001"', false)
            ->assertSee('aria-label="Status persiapan VT-EDIT-001"', false)
            ->assertSee(route('clients.status', $job), false)
            ->assertSee(route('clients.destroy', $job), false)
            ->assertSee('changeInlineJobStatus($event', false)
            ->assertSeeInOrder([
                'value="Terjadwal">Terjadwal</option>',
                'value="Berjalan">Berjalan</option>',
                'value="Selesai">Selesai</option>',
                'value="Dibatalkan">Dibatalkan</option>',
                'value="Edit belum selesai">Edit belum selesai</option>',
                'value="Follow Up">Follow Up</option>',
                'value="Nunggu DP">Nunggu DP</option>',
            ], false)
            ->assertDontSee('value="Penawaran">Penawaran</option>', false)
            ->assertSee('value="Selesai">Selesai</option>', false)
            ->assertSee('value="Semua Siap">Semua Siap</option>', false)
            ->assertSee('value="Belum Ploting Kru">Belum Ploting Kru</option>', false)
            ->assertSee('value="Dibatalkan">Dibatalkan</option>', false);
    }

    public function test_edit_client_saves_costs_without_changing_paid_amount_and_shows_cash_based_net_profit(): void
    {
        $this->travelTo('2026-12-09 10:00:00');
        $role = Role::query()->create([
            'slug' => 'admin',
            'name' => 'Administrator',
        ]);
        $user = User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);
        $client = Client::query()->create([
            'client_code' => 'CL-EDIT-COST-001',
            'name' => 'Klien Edit Biaya',
        ]);
        $job = Job::query()->create([
            'job_code' => 'VT-EDIT-COST-001',
            'client_id' => $client->id,
            'title' => 'Klien Edit Biaya',
            'job_type' => 'Dokumentasi Gathering',
            'job_date' => '2026-12-10',
            'transaction_amount' => 10000000,
            'status' => 'Berjalan',
            'preparation_status' => 'Belum Ploting Kru',
        ]);
        Payment::query()->create([
            'payment_code' => 'PAY-EDIT-COST-001',
            'job_id' => $job->id,
            'client_id' => $client->id,
            'payment_date' => '2026-12-10',
            'amount' => 5000000,
            'payment_stage' => 'DP pertama',
            'method' => 'Transfer Bank',
            'verification_status' => 'Terverifikasi',
            'recorded_by' => $user->id,
        ]);
        $crew = CrewMember::query()->create([
            'name' => 'Kru Edit Biaya',
            'default_position' => 'FG',
            'is_active' => true,
        ]);
        $assignment = JobCrew::query()->create([
            'job_id' => $job->id,
            'crew_member_id' => $crew->id,
            'position' => 'FG',
            'fee' => 0,
            'assigned_date' => '2026-12-10',
            'payment_status' => 'Belum Dibayar',
        ]);
        $secondCrew = CrewMember::query()->create([
            'name' => 'Kru Edit Biaya Kedua',
            'default_position' => 'FG',
            'is_active' => true,
        ]);
        JobCrew::query()->create([
            'job_id' => $job->id,
            'crew_member_id' => $secondCrew->id,
            'position' => 'FG',
            'fee' => 0,
            'assigned_date' => '2026-12-10',
            'payment_status' => 'Belum Dibayar',
        ]);

        $this->actingAs($user)
            ->put(route('clients.update', $job), [
                'name' => 'Klien Edit Biaya',
                'job_type' => 'Dokumentasi Gathering',
                'job_date' => '2026-12-10',
                'transaction_amount' => '10000000',
                'paid_amount' => '5000000',
                'crew_cost' => '2000000',
                'operational_cost' => '1000000',
                'status' => 'Berjalan',
                'preparation_status' => 'Belum Ploting Kru',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('job_crew', [
            'job_id' => $job->id,
            'crew_member_id' => $crew->id,
            'fee' => 1000000,
        ]);
        $this->assertDatabaseHas('job_crew', [
            'job_id' => $job->id,
            'crew_member_id' => $secondCrew->id,
            'fee' => 1000000,
        ]);
        $this->assertDatabaseHas('operational_expenses', [
            'job_id' => $job->id,
            'client_id' => $client->id,
            'amount' => 1000000,
        ]);

        $this->get(route('clients.show', $job))
            ->assertOk()
            ->assertJsonPath('job.total_paid', 5000000)
            ->assertJsonPath('job.crew_cost', 2000000)
            ->assertJsonPath('job.operational_cost', 1000000)
            ->assertJsonPath('job.net_profit', 2000000);

        $this->get(route('clients.index', ['period' => '2026-12']))
            ->assertOk()
            ->assertSeeInOrder(['Total Laba Bersih', 'Rp2.000.000']);

        $this->get(route('dashboard', ['period' => '2026-12']))
            ->assertOk()
            ->assertSeeInOrder(['Total Laba Bersih', 'Rp2.000.000']);

        $this->get(route('finance.index', ['period' => '2026-12']))
            ->assertOk()
            ->assertSeeInOrder(['Total Laba', 'Rp2.000.000']);

        $monthlyTrend = app(FinanceService::class)->getMonthlyTrend('2026-12', 6);
        $this->assertSame(2000000, $monthlyTrend[5]['profit']);

        $this->actingAs($user)
            ->post(route('crew-costs.pay', $assignment), [
                'amount' => '500000',
                'paid_date' => '2026-12-10',
                'method' => 'Transfer Bank',
            ])
            ->assertRedirect();

        $this->from(route('clients.index'))
            ->put(route('clients.update', $job), [
                'name' => 'Klien Edit Biaya',
                'job_type' => 'Dokumentasi Gathering',
                'job_date' => '2026-12-10',
                'transaction_amount' => '10000000',
                'paid_amount' => '5000000',
                'crew_cost' => '400000',
                'operational_cost' => '1000000',
                'status' => 'Berjalan',
                'preparation_status' => 'Belum Ploting Kru',
            ])
            ->assertRedirect(route('clients.index'))
            ->assertSessionHasErrors('crew_cost');

        $this->assertDatabaseHas('job_crew', [
            'id' => $assignment->id,
            'fee' => 1000000,
        ]);
    }

    public function test_user_without_finance_permission_cannot_change_crew_cost_when_editing_client(): void
    {
        $role = Role::query()->create([
            'slug' => 'manager',
            'name' => 'Manager',
            'permissions' => ['clients.manage' => true],
        ]);
        $user = User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);
        $client = Client::query()->create([
            'client_code' => 'CL-EDIT-COST-FORBIDDEN',
            'name' => 'Klien Biaya Terbatas',
        ]);
        $job = Job::query()->create([
            'job_code' => 'VT-EDIT-COST-FORBIDDEN',
            'client_id' => $client->id,
            'title' => 'Klien Biaya Terbatas',
            'job_type' => 'Dokumentasi Gathering',
            'job_date' => '2026-12-10',
            'transaction_amount' => 10000000,
            'status' => 'Nunggu DP',
        ]);

        $this->actingAs($user)
            ->put(route('clients.update', $job), [
                'name' => 'Klien Biaya Terbatas',
                'job_type' => 'Dokumentasi Gathering',
                'job_date' => '2026-12-10',
                'transaction_amount' => '10000000',
                'crew_cost' => '500000',
                'status' => 'Nunggu DP',
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('jobs', [
            'id' => $job->id,
            'transaction_amount' => 10000000,
        ]);
        $this->assertDatabaseMissing('job_crew', [
            'job_id' => $job->id,
        ]);
    }

    public function test_client_net_profit_is_zero_when_no_payment_has_been_received(): void
    {
        $role = Role::query()->create([
            'slug' => 'admin',
            'name' => 'Administrator',
        ]);
        $user = User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);
        $client = Client::query()->create([
            'client_code' => 'CL-UNPAID-001',
            'name' => 'Klien Belum Bayar',
        ]);
        $job = Job::query()->create([
            'job_code' => 'VT-UNPAID-001',
            'client_id' => $client->id,
            'title' => 'Klien Belum Bayar',
            'job_type' => 'Dokumentasi Gathering',
            'job_date' => '2026-12-10',
            'transaction_amount' => 10000000,
            'status' => 'Berjalan',
            'preparation_status' => 'Belum Ploting Kru',
        ]);
        $crew = CrewMember::query()->create([
            'name' => 'Kru Belum Bayar',
            'default_position' => 'FG',
            'is_active' => true,
        ]);
        JobCrew::query()->create([
            'job_id' => $job->id,
            'crew_member_id' => $crew->id,
            'position' => 'FG',
            'fee' => 2000000,
            'assigned_date' => '2026-12-10',
            'payment_status' => 'Belum Dibayar',
        ]);
        OperationalExpense::query()->create([
            'expense_code' => 'EXP-UNPAID-001',
            'job_id' => $job->id,
            'client_id' => $client->id,
            'expense_date' => '2026-12-10',
            'name' => 'Biaya lain-lain pekerjaan',
            'category' => 'Operasional Lainnya',
            'amount' => 1000000,
            'recorded_by' => $user->id,
        ]);

        $this->actingAs($user)
            ->get(route('clients.index', ['period' => '2026-12']))
            ->assertOk()
            ->assertSee('xl:grid-cols-5', false)
            ->assertSeeInOrder([
                'Total Pekerjaan',
                '1',
                'Total Klien',
                '1',
                'Total Omzet',
                'Rp10.000.000',
                'Total Laba Bersih',
                'Rp0',
                'Sisa Tagihan',
                'Rp10.000.000',
            ])
            ->assertSeeInOrder([
                'VT-UNPAID-001',
                'Rp10.000.000',
                'Rp0',
                'Rp10.000.000',
                'Rp0',
                'Rp2.000.000',
                'Rp1.000.000',
            ]);

        $this->actingAs($user)
            ->get(route('clients.show', $job))
            ->assertOk()
            ->assertJsonPath('job.total_paid', 0)
            ->assertJsonPath('job.crew_cost', 2000000)
            ->assertJsonPath('job.operational_cost', 1000000)
            ->assertJsonPath('job.net_profit', 0);

        $this->get(route('dashboard', ['period' => '2026-12']))
            ->assertOk()
            ->assertSeeInOrder(['Total Laba Bersih', 'Rp0']);

        $this->get(route('finance.index', ['period' => '2026-12']))
            ->assertOk()
            ->assertSeeInOrder(['Total Laba', 'Rp0']);

        $monthlyTrend = app(FinanceService::class)->getMonthlyTrend('2026-12', 6);
        $this->assertSame(0, $monthlyTrend[5]['profit']);
    }

    public function test_client_loss_is_included_in_revenue_and_overall_net_profit_when_costs_exceed_transaction_amount(): void
    {
        $role = Role::query()->create([
            'slug' => 'admin',
            'name' => 'Administrator',
        ]);
        $user = User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);
        $client = Client::query()->create([
            'client_code' => 'CL-LOSS-001',
            'name' => 'Klien Rugi',
        ]);
        $job = Job::query()->create([
            'job_code' => 'VT-LOSS-001',
            'client_id' => $client->id,
            'title' => 'Klien Rugi',
            'job_type' => 'Dokumentasi Gathering',
            'job_date' => '2026-12-10',
            'transaction_amount' => 2500000,
            'status' => 'Berjalan',
            'preparation_status' => 'Belum Ploting Kru',
        ]);
        $crew = CrewMember::query()->create([
            'name' => 'Kru Klien Rugi',
            'default_position' => 'FG',
            'is_active' => true,
        ]);
        JobCrew::query()->create([
            'job_id' => $job->id,
            'crew_member_id' => $crew->id,
            'position' => 'FG',
            'fee' => 2000000,
            'assigned_date' => '2026-12-10',
            'payment_status' => 'Belum Dibayar',
        ]);
        OperationalExpense::query()->create([
            'expense_code' => 'EXP-LOSS-001',
            'job_id' => $job->id,
            'client_id' => $client->id,
            'expense_date' => '2026-12-10',
            'name' => 'Biaya lain-lain pekerjaan',
            'category' => 'Operasional Lainnya',
            'amount' => 1000000,
            'recorded_by' => $user->id,
        ]);

        $summary = app(FinanceService::class)->summarizePeriod('2026-12');
        $this->assertSame(2500000, $summary['total_revenue']);
        $this->assertSame(3000000, $summary['total_cost']);
        $this->assertSame(-500000, $summary['net_profit']);
        $this->assertSame(-500000, app(FinanceService::class)->receivedNetProfitForPeriod('2026-12'));

        $this->actingAs($user)
            ->get(route('clients.index', ['period' => '2026-12']))
            ->assertOk()
            ->assertSeeInOrder([
                'Total Omzet',
                'Rp2.500.000',
                'Total Laba Bersih',
                '-Rp500.000',
                'VT-LOSS-001',
                '-Rp500.000',
            ])
            ->assertSee('text-rose-700', false);

        $this->get(route('clients.show', $job))
            ->assertOk()
            ->assertJsonPath('job.net_profit', -500000);

        $this->get(route('dashboard', ['period' => '2026-12']))
            ->assertOk()
            ->assertSeeInOrder(['Total Laba Bersih', '-Rp500.000']);

        $this->get(route('finance.index', ['period' => '2026-12']))
            ->assertOk()
            ->assertSeeInOrder(['Total Laba', '-Rp500.000']);

        $monthlyTrend = app(FinanceService::class)->getMonthlyTrend('2026-12', 6);
        $this->assertSame(-500000, $monthlyTrend[5]['profit']);
    }
}
