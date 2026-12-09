<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Job;
use App\Models\JobCrew;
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
                'status' => 'Penawaran',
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
                'status' => 'Penawaran',
            ]);

        $response->assertRedirect(route('clients.index', ['period' => '2026-12']));

        $client = Client::query()->where('name', 'Klien Tanpa Judul')->firstOrFail();
        $this->assertDatabaseHas('jobs', [
            'client_id' => $client->id,
            'title' => 'Klien Tanpa Judul',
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
                'status' => 'Penawaran',
            ])
            ->assertRedirect(route('clients.index', ['period' => '2026-12']))
            ->assertSessionHas('success', 'Data klien & pekerjaan berhasil disimpan.');

        $this->get(route('clients.index', ['period' => '2026-12']))
            ->assertOk()
            ->assertSee('Klien Baru Desember');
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
                'status' => 'Penawaran',
                'crew_names' => 'Fadly, Adinda',
            ])
            ->assertRedirect(route('clients.index', ['period' => '2026-12']));

        $job = Job::query()->whereHas('client', fn ($query) => $query->where('name', 'Klien WhatsApp'))->firstOrFail();

        $this->assertSame(2, JobCrew::query()->where('job_id', $job->id)->count());

        $this->get(route('clients.index', ['period' => '2026-12']))
            ->assertOk()
            ->assertSee('081234567890')
            ->assertSee('https://wa.me/6281234567890', false);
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
                'status' => 'Penawaran',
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
            'status' => 'Penawaran',
            'preparation_status' => 'Belum Disiapkan',
        ]);

        $this->actingAs($user)
            ->put(route('clients.update', $job), [
                'name' => 'Klien Edit',
                'job_type' => 'Dokumentasi Gathering',
                'job_date' => '2026-12-10',
                'transaction_amount' => '18000000',
                'paid_amount' => '7000000',
                'status' => 'Terjadwal',
            ])
            ->assertRedirect();

        $job->refresh();

        $this->assertSame('Terjadwal', $job->status);
        $this->assertSame(7000000, $job->totalPaid());
        $this->assertSame(11000000, $job->remainingBalance());

        $this->get(route('clients.index', ['period' => '2026-12']))
            ->assertOk()
            ->assertSee('name="paid_amount"', false)
            ->assertSee('name="status"', false);
    }
}
