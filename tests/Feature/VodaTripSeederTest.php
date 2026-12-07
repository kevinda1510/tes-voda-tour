<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\VodaTripSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VodaTripSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_only_owner_and_employee_roles_and_assigns_accounts(): void
    {
        $this->seed(VodaTripSeeder::class);

        $this->assertSame(['Karyawan', 'Owner'], Role::query()->orderBy('name')->pluck('name')->all());

        $owner = User::query()->where('email', 'ono@vodatrip.co')->firstOrFail();
        $this->assertSame('Pak Ono', $owner->name);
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
