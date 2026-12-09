<?php

namespace Tests\Feature;

use App\Models\Client;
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

        $response->assertRedirect(route('clients.index'));

        $client = Client::query()->where('name', 'Klien Tanpa Judul')->firstOrFail();
        $this->assertDatabaseHas('jobs', [
            'client_id' => $client->id,
            'title' => 'Klien Tanpa Judul',
        ]);

        $this->get(route('schedules.index', ['view' => 'day', 'date' => '2026-12-10']))
            ->assertOk()
            ->assertSee('Klien Tanpa Judul');
    }
}
