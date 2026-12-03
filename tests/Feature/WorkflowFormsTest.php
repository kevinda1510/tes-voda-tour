<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Job;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_schedule_succeeds_when_optional_city_is_omitted(): void
    {
        $user = $this->createAdmin();

        $this->actingAs($user)
            ->from(route('schedules.index'))
            ->post(route('schedules.store'), [
                'client_name' => 'Klien Jadwal',
                'title' => 'Pekerjaan tanpa kota',
                'job_type' => 'Dokumentasi Gathering',
                'job_date' => '2026-12-10',
                'preparation_status' => 'Belum Disiapkan',
            ])
            ->assertRedirect(route('schedules.index'));

        $client = Client::query()->where('name', 'Klien Jadwal')->firstOrFail();
        $this->assertDatabaseHas('jobs', [
            'client_id' => $client->id,
            'title' => 'Pekerjaan tanpa kota',
            'location' => null,
        ]);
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
            'preparation_status' => 'Belum Disiapkan',
        ]);
    }
}
