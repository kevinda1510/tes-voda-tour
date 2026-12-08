<?php

namespace Tests\Feature;

use App\Models\DailyReport;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DailyReportWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_must_select_an_employee_before_viewing_only_that_employees_reports(): void
    {
        $owner = $this->createUserWithRole('admin', 'Owner');
        $employee = $this->createUserWithRole('staff', 'Karyawan');
        $otherEmployee = $this->createUserWithRole('staff', 'Karyawan lain');
        $report = $this->createReportFor($employee, 'Laporan karyawan terpilih');
        $otherReport = $this->createReportFor($otherEmployee, 'Laporan karyawan lain');

        $this->actingAs($owner)
            ->get(route('daily-reports.index'))
            ->assertOk()
            ->assertSee('Pilih karyawan untuk melihat laporan hariannya.')
            ->assertDontSee($report->description)
            ->assertDontSee($otherReport->description)
            ->assertDontSee('Tambah laporan')
            ->assertDontSee('Aksi');

        $this->get(route('daily-reports.index', ['user_id' => $employee->id]))
            ->assertOk()
            ->assertSee($report->description)
            ->assertDontSee($otherReport->description)
            ->assertDontSee('openEdit(@js(', false)
            ->assertDontSee('Edit laporan harian')
            ->assertDontSee('Hapus');
    }

    public function test_employee_can_create_a_report_only_for_themselves(): void
    {
        $employee = $this->createUserWithRole('staff', 'Karyawan');
        $owner = $this->createUserWithRole('admin', 'Owner');

        $this->actingAs($employee)
            ->post(route('daily-reports.store'), [
                'user_id' => $owner->id,
                'report_date' => '2026-12-08',
                'task_type' => 'Rutinan',
                'description' => 'Laporan milik karyawan',
                'due_date' => '2026-12-08',
                'notes' => 'Selesai',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('daily_reports', [
            'user_id' => $employee->id,
            'description' => 'Laporan milik karyawan',
        ]);
        $this->assertDatabaseMissing('daily_reports', [
            'user_id' => $owner->id,
            'description' => 'Laporan milik karyawan',
        ]);
    }

    public function test_owner_cannot_create_edit_or_delete_employee_reports(): void
    {
        $owner = $this->createUserWithRole('admin', 'Owner');
        $employee = $this->createUserWithRole('staff', 'Karyawan');
        $report = $this->createReportFor($employee, 'Laporan hanya-baca');

        $this->actingAs($owner)
            ->post(route('daily-reports.store'), [
                'report_date' => '2026-12-08',
                'task_type' => 'Rutinan',
                'description' => 'Laporan dari Owner',
            ])
            ->assertForbidden();

        $this->put(route('daily-reports.update', $report), [
            'report_date' => '2026-12-08',
            'task_type' => 'By Request',
            'description' => 'Laporan diubah Owner',
        ])->assertForbidden();

        $this->delete(route('daily-reports.destroy', $report))
            ->assertForbidden();

        $this->assertDatabaseHas('daily_reports', [
            'id' => $report->id,
            'description' => 'Laporan hanya-baca',
            'deleted_at' => null,
        ]);
    }

    public function test_employee_can_update_their_own_report_but_not_another_employees_report(): void
    {
        $employee = $this->createUserWithRole('staff', 'Karyawan');
        $otherEmployee = $this->createUserWithRole('staff', 'Karyawan lain');
        $ownReport = $this->createReportFor($employee, 'Laporan awal');
        $otherReport = $this->createReportFor($otherEmployee, 'Laporan rekan');
        $payload = [
            'report_date' => '2026-12-08',
            'task_type' => 'Rutinan',
            'description' => 'Laporan diperbarui',
            'due_date' => '2026-12-08',
            'notes' => null,
        ];

        $this->actingAs($employee)
            ->put(route('daily-reports.update', $ownReport), $payload)
            ->assertRedirect();

        $this->put(route('daily-reports.update', $otherReport), $payload)
            ->assertForbidden();

        $this->assertDatabaseHas('daily_reports', [
            'id' => $ownReport->id,
            'user_id' => $employee->id,
            'description' => 'Laporan diperbarui',
        ]);
        $this->assertDatabaseHas('daily_reports', [
            'id' => $otherReport->id,
            'description' => 'Laporan rekan',
        ]);
    }

    public function test_owner_must_select_an_active_employee_to_export_reports(): void
    {
        $owner = $this->createUserWithRole('admin', 'Owner');
        $employee = $this->createUserWithRole('staff', 'Karyawan');

        $this->actingAs($owner)
            ->get(route('daily-reports.export.excel'))
            ->assertSessionHasErrors('user_id');

        $this->get(route('daily-reports.export.excel', ['user_id' => $employee->id]))
            ->assertDownload('laporan-harian-vodatrip.xlsx');
    }

    private function createUserWithRole(string $slug, string $name): User
    {
        $role = Role::query()->firstOrCreate(
            ['slug' => $slug],
            ['name' => $name, 'permissions' => []]
        );

        return User::factory()->create([
            'role_id' => $role->id,
            'is_active' => true,
        ]);
    }

    private function createReportFor(User $employee, string $description): DailyReport
    {
        return DailyReport::query()->create([
            'user_id' => $employee->id,
            'report_date' => '2026-12-08',
            'task_type' => 'Rutinan',
            'description' => $description,
            'due_date' => '2026-12-08',
            'is_on_time' => true,
        ]);
    }
}
