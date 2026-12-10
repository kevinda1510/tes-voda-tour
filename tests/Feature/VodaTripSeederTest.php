<?php

namespace Tests\Feature;

use App\Models\CrewPayment;
use App\Models\Job;
use App\Models\JobCrew;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\VodaTripSeeder;
use Illuminate\Database\Eloquent\Builder;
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

    public function test_seeder_creates_a_partially_paid_crew_assignment_with_a_payment_ledger_entry(): void
    {
        $this->seed(VodaTripSeeder::class);

        $assignment = JobCrew::query()
            ->whereHas('job', static fn (Builder $query): Builder => $query->where('job_code', 'VT-2612-001'))
            ->whereHas('crewMember', static fn (Builder $query): Builder => $query->where('name', 'Fadly'))
            ->firstOrFail();

        $this->assertDatabaseHas('job_crew', [
            'id' => $assignment->id,
            'fee' => 1250000,
            'payment_status' => 'Dibayar Sebagian',
        ]);
        $this->assertDatabaseHas('crew_payments', [
            'job_crew_id' => $assignment->id,
            'amount' => 625000,
            'type' => CrewPayment::TYPE_PAYMENT,
        ]);
    }

    public function test_every_seeded_paid_in_full_crew_assignment_has_a_payment_entry(): void
    {
        $this->seed(VodaTripSeeder::class);

        $assignmentsWithoutPayment = JobCrew::query()
            ->where('payment_status', 'Lunas')
            ->whereDoesntHave('crewPayments', static fn (Builder $query): Builder => $query->where('type', CrewPayment::TYPE_PAYMENT))
            ->count();

        $this->assertSame(0, $assignmentsWithoutPayment);
    }
}
