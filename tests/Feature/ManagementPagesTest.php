<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManagementPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_team_management(): void
    {
        $this->actingAs($this->createAdmin())
            ->get(route('team.index'))
            ->assertOk();
    }

    public function test_admin_can_open_report_center_and_preview(): void
    {
        $this->actingAs($this->createAdmin())
            ->get(route('reports.index'))
            ->assertOk();

        $this->get(route('reports.preview', ['type' => 'clients']))
            ->assertOk();
    }

    public function test_admin_can_open_settings(): void
    {
        $this->actingAs($this->createAdmin())
            ->get(route('settings.index'))
            ->assertOk();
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
}
