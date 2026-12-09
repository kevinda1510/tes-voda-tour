<?php

namespace Tests\Feature;

use App\Models\DailyChecklist;
use App\Models\Role;
use App\Models\RoutineTask;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChecklistWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_view_and_complete_an_assigned_routine(): void
    {
        $employee = $this->createUserWithRole('staff', 'Karyawan');
        $otherEmployee = $this->createUserWithRole('staff', 'PIC lain');
        $routine = $this->createRoutineFor($employee);
        $otherRoutine = $this->createRoutineFor($otherEmployee, 'Tugas PIC lain');

        $this->actingAs($employee)
            ->get(route('checklists.index'))
            ->assertOk()
            ->assertSee($routine->name)
            ->assertDontSee($otherRoutine->name);

        $this->postJson(route('checklists.toggle'), [
            'routine_task_id' => $routine->id,
            'checklist_date' => '2026-12-08',
        ])
            ->assertOk()
            ->assertJson(['status' => 'ok', 'is_completed' => true]);

        $entry = DailyChecklist::query()
            ->where('routine_task_id', $routine->id)
            ->where('user_id', $employee->id)
            ->firstOrFail();

        $this->assertSame('2026-12-08', $entry->checklist_date->toDateString());
        $this->assertTrue($entry->is_completed);
    }

    public function test_employee_cannot_complete_future_routine_day(): void
    {
        $this->travelTo('2026-12-09 10:00:00');
        $employee = $this->createUserWithRole('staff', 'Karyawan');
        $routine = $this->createRoutineFor($employee);

        $this->actingAs($employee)
            ->postJson(route('checklists.toggle'), [
                'routine_task_id' => $routine->id,
                'checklist_date' => '2026-12-10',
            ])
            ->assertUnprocessable();

        $this->assertDatabaseMissing('daily_checklists', [
            'routine_task_id' => $routine->id,
            'checklist_date' => '2026-12-10',
        ]);
    }

    public function test_employee_cannot_complete_another_employees_routine_and_receives_403(): void
    {
        $employee = $this->createUserWithRole('staff', 'Karyawan');
        $assignedEmployee = $this->createUserWithRole('staff', 'PIC');
        $routine = $this->createRoutineFor($assignedEmployee);

        $this->actingAs($employee)
            ->postJson(route('checklists.toggle'), [
                'routine_task_id' => $routine->id,
                'checklist_date' => '2026-12-08',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('daily_checklists', [
            'routine_task_id' => $routine->id,
            'user_id' => $assignedEmployee->id,
            'checklist_date' => '2026-12-08',
        ]);
    }

    public function test_owner_can_view_but_cannot_complete_an_employee_routine(): void
    {
        $owner = $this->createUserWithRole('admin', 'Owner');
        $employee = $this->createUserWithRole('staff', 'Karyawan');
        $routine = $this->createRoutineFor($employee);

        $this->actingAs($owner)
            ->get(route('checklists.index'))
            ->assertOk()
            ->assertSee($routine->name)
            ->assertSee('disabled', false)
            ->assertSee('Hanya karyawan yang ditugaskan dapat mencentang');

        $this->postJson(route('checklists.toggle'), [
            'routine_task_id' => $routine->id,
            'checklist_date' => '2026-12-08',
        ])->assertForbidden();

        $this->assertDatabaseMissing('daily_checklists', [
            'routine_task_id' => $routine->id,
            'user_id' => $employee->id,
            'checklist_date' => '2026-12-08',
        ]);
    }

    public function test_owner_can_add_a_routine_for_an_employee(): void
    {
        $owner = $this->createUserWithRole('admin', 'Owner');
        $employee = $this->createUserWithRole('staff', 'Karyawan');

        $this->actingAs($owner)
            ->get(route('checklists.index'))
            ->assertOk()
            ->assertSee('<option value="'.$employee->id.'">'.$employee->name.'</option>', false)
            ->assertDontSee('<option value="'.$owner->id.'">'.$owner->name.'</option>', false);

        $this->post(route('checklists.routines.store'), [
            'name' => 'Periksa armada',
            'user_id' => $employee->id,
            'due_time' => '09.00 WIB',
            'active_days' => ['Senin', 'Rabu', 'Jumat'],
        ])
            ->assertRedirect();

        $this->assertDatabaseHas('routine_tasks', [
            'name' => 'Periksa armada',
            'user_id' => $employee->id,
            'is_active' => true,
            'active_days' => 'Senin, Rabu, Jumat',
        ]);
    }

    public function test_owner_cannot_assign_a_routine_to_themselves(): void
    {
        $owner = $this->createUserWithRole('admin', 'Owner');

        $this->actingAs($owner)
            ->post(route('checklists.routines.store'), [
                'name' => 'Rutinitas Owner',
                'user_id' => $owner->id,
                'due_time' => '09.00 WIB',
                'active_days' => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'],
            ])
            ->assertSessionHasErrors('user_id');

        $this->assertDatabaseMissing('routine_tasks', [
            'name' => 'Rutinitas Owner',
            'user_id' => $owner->id,
        ]);
    }

    public function test_employee_cannot_add_a_routine_and_receives_403(): void
    {
        $employee = $this->createUserWithRole('staff', 'Karyawan');

        $this->actingAs($employee)
            ->post(route('checklists.routines.store'), [])
            ->assertForbidden();

        $this->assertDatabaseCount('routine_tasks', 0);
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

    private function createRoutineFor(User $employee, string $name = 'Cek perlengkapan'): RoutineTask
    {
        return RoutineTask::query()->create([
            'name' => $name,
            'user_id' => $employee->id,
            'frequency' => 'Harian',
            'active_days' => 'Senin - Jumat',
            'due_time' => '09.00 WIB',
            'is_active' => true,
        ]);
    }
}
