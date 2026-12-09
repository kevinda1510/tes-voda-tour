<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\VodaTripSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VodaTripSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_does_not_change_november_revenue(): void
    {
        $this->seed(VodaTripSeeder::class);

        $this->assertSame(
            73470000,
            (int) Job::query()
                ->whereYear('job_date', 2026)
                ->whereMonth('job_date', 11)
                ->sum('transaction_amount')
        );
    }

    public function test_seeder_creates_only_owner_and_employee_roles_and_assigns_accounts(): void
    {
        $this->seed(VodaTripSeeder::class);

        $this->assertSame(['admin', 'staff'], Role::query()->orderBy('slug')->pluck('slug')->all());

        $owner = User::query()->where('email', 'ono@vodatrip.co')->firstOrFail();
        $this->assertSame('admin', $owner->role->slug);
        $this->assertSame('Owner', $owner->role->name);

        $employees = User::query()
            ->whereIn('email', ['fadly@vodatrip.id', 'adinda@vodatrip.id', 'dalfa@vodatrip.id'])
            ->with('role')
            ->orderBy('email')
            ->get();

        $this->assertSame(['staff', 'staff', 'staff'], $employees->pluck('role.slug')->all());
    }
}
