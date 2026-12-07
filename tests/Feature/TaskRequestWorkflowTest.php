<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskRequestWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_creates_an_unaccepted_request_for_one_employee(): void
    {
        $owner = $this->createUserWithRole('admin', 'Owner');
        $employee = $this->createUserWithRole('staff', 'Karyawan');

        $this->actingAs($owner)
            ->post(route('tasks.store'), [
                'title' => 'Siapkan rundown',
                'pic_id' => $employee->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('tasks', [
            'title' => 'Siapkan rundown',
            'created_by' => $owner->id,
            'status' => 'Belum Diproses',
            'progress_percent' => 0,
            'accepted_at' => null,
            'due_date' => null,
            'priority' => 'Sedang',
        ]);
        $this->assertDatabaseHas('task_assignments', [
            'user_id' => $employee->id,
            'is_primary' => true,
        ]);
        $this->assertDatabaseCount('task_assignments', 1);

        $task = Task::query()->where('title', 'Siapkan rundown')->firstOrFail();

        $this->patch(route('tasks.status', $task), ['status' => 'Selesai'])
            ->assertForbidden();

        $this->get(route('tasks.index'))
            ->assertOk()
            ->assertSee('Buat request');

        $this->actingAs($employee)
            ->get(route('tasks.index'))
            ->assertOk()
            ->assertSee('Terima tugas')
            ->assertDontSee('Buat request');
    }

    public function test_owner_can_create_a_request_with_an_optional_deadline(): void
    {
        $owner = $this->createUserWithRole('admin', 'Owner');
        $employee = $this->createUserWithRole('staff', 'Karyawan');

        $this->actingAs($owner)
            ->post(route('tasks.store'), [
                'title' => 'Kirim proposal',
                'pic_id' => $employee->id,
                'due_date' => '2026-12-10',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('tasks', [
            'title' => 'Kirim proposal',
            'due_date' => '2026-12-10',
        ]);
    }

    public function test_employee_cannot_create_a_task_request(): void
    {
        $employee = $this->createUserWithRole('staff', 'Karyawan');

        $this->actingAs($employee)
            ->post(route('tasks.store'), [])
            ->assertForbidden();
    }

    public function test_employee_must_accept_a_request_before_updating_its_status(): void
    {
        $owner = $this->createUserWithRole('admin', 'Owner');
        $employee = $this->createUserWithRole('staff', 'Karyawan');
        $task = $this->createTask($owner, $employee);

        $this->actingAs($employee)
            ->patch(route('tasks.status', $task), ['status' => 'Sedang Diproses'])
            ->assertForbidden();

        $this->post(route('tasks.accept', $task))
            ->assertRedirect();

        $this->patch(route('tasks.status', $task), ['status' => 'Sedang Diproses'])
            ->assertRedirect();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'Sedang Diproses',
            'progress_percent' => 25,
        ]);
        $this->assertNotNull($task->fresh()->accepted_at);

        $this->patch(route('tasks.status', $task), ['status' => 'Selesai'])
            ->assertRedirect();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'Selesai',
            'progress_percent' => 100,
        ]);
    }

    public function test_employee_cannot_accept_or_update_another_employees_request(): void
    {
        $owner = $this->createUserWithRole('admin', 'Owner');
        $assignedEmployee = $this->createUserWithRole('staff', 'Karyawan');
        $otherEmployee = $this->createUserWithRole('staff', 'Karyawan');
        $task = $this->createTask($owner, $assignedEmployee, [
            'accepted_at' => now(),
        ]);

        $this->actingAs($otherEmployee)
            ->post(route('tasks.accept', $task))
            ->assertForbidden();

        $this->patch(route('tasks.status', $task), ['status' => 'Selesai'])
            ->assertForbidden();
    }

    public function test_owner_reassigning_a_request_resets_acceptance_and_progress(): void
    {
        $owner = $this->createUserWithRole('admin', 'Owner');
        $originalEmployee = $this->createUserWithRole('staff', 'Karyawan');
        $newEmployee = $this->createUserWithRole('staff', 'Karyawan');
        $task = $this->createTask($owner, $originalEmployee, [
            'status' => 'Sedang Diproses',
            'progress_percent' => 60,
            'accepted_at' => now(),
        ]);

        $this->actingAs($owner)
            ->put(route('tasks.update', $task), [
                'title' => $task->title,
                'description' => $task->description,
                'pic_id' => $newEmployee->id,
                'priority' => $task->priority,
                'due_date' => null,
                'notes' => $task->notes,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'Belum Diproses',
            'progress_percent' => 0,
            'accepted_at' => null,
        ]);
        $this->assertDatabaseHas('task_assignments', [
            'task_id' => $task->id,
            'user_id' => $newEmployee->id,
            'is_primary' => true,
        ]);
        $this->assertDatabaseMissing('task_assignments', [
            'task_id' => $task->id,
            'user_id' => $originalEmployee->id,
        ]);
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

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createTask(User $owner, User $employee, array $attributes = []): Task
    {
        $task = Task::query()->create(array_merge([
            'task_code' => 'TSK-TEST-001',
            'title' => 'Request uji',
            'priority' => 'Sedang',
            'status' => 'Belum Diproses',
            'progress_percent' => 0,
            'created_by' => $owner->id,
        ], $attributes));

        $task->assignees()->attach($employee->id, ['is_primary' => true]);

        return $task;
    }
}
