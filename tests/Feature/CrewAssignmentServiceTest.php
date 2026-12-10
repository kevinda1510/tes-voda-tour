<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\CrewMember;
use App\Models\CrewPayment;
use App\Models\CrewRate;
use App\Models\Job;
use App\Models\JobCrew;
use App\Models\User;
use App\Services\CrewAssignmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CrewAssignmentServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_assignment_prefers_member_job_rate_and_rejects_duplicate_assignment(): void
    {
        $job = $this->createJob();
        $crewMember = $this->createCrewMember();
        $genericRate = CrewRate::query()->create([
            'position' => 'FG',
            'default_fee' => 100_000,
        ]);
        $memberJobRate = CrewRate::query()->create([
            'position' => 'FG',
            'crew_member_id' => $crewMember->id,
            'job_type' => $job->job_type,
            'default_fee' => 150_000,
        ]);

        $service = app(CrewAssignmentService::class);
        $assignment = $service->assign($job, $crewMember, 'FG');

        $this->assertSame(150_000, $assignment->fee);
        $this->assertSame('rate_card', $assignment->fee_source);
        $this->assertSame($memberJobRate->id, $assignment->crew_rate_id);
        $this->assertDatabaseHas('crew_rates', ['id' => $genericRate->id]);

        try {
            $service->assign($job, $crewMember, 'FG');
            $this->fail('A duplicate crew assignment should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('crew_member_id', $exception->errors());
        }
    }

    public function test_partial_payments_and_refunds_recalculate_paid_and_remaining_amounts(): void
    {
        $job = $this->createJob();
        $crewMember = $this->createCrewMember();
        $user = User::factory()->create();
        $service = app(CrewAssignmentService::class);
        $assignment = $service->assign($job, $crewMember, 'FG', 1_000);

        $service->pay($assignment, 600, '2026-11-10', 'Transfer Bank', null, null, $user);
        $assignment->refresh();

        $this->assertSame('Dibayar Sebagian', $assignment->payment_status);
        $this->assertSame(600, $assignment->paidAmount());
        $this->assertSame(400, $assignment->remainingAmount());

        $refund = $service->refund($assignment, 100, '2026-11-11', 'Transfer Bank', null, 'Pengembalian sebagian', $user);
        $assignment->refresh();

        $this->assertSame(CrewPayment::TYPE_REFUND, $refund->type);
        $this->assertSame('Dibayar Sebagian', $assignment->payment_status);
        $this->assertSame(500, $assignment->paidAmount());
        $this->assertSame(500, $assignment->remainingAmount());

        $service->pay($assignment, 500, '2026-11-12', 'Transfer Bank', null, null, $user);
        $assignment->refresh();

        $this->assertSame('Lunas', $assignment->payment_status);
        $this->assertSame(1_000, $assignment->paidAmount());
        $this->assertSame(0, $assignment->remainingAmount());
    }

    public function test_payment_cannot_exceed_remaining_fee_and_refund_cannot_exceed_net_paid(): void
    {
        $job = $this->createJob();
        $crewMember = $this->createCrewMember();
        $user = User::factory()->create();
        $service = app(CrewAssignmentService::class);
        $assignment = $service->assign($job, $crewMember, 'FG', 1_000);

        try {
            $service->pay($assignment, 1_001, null, 'Transfer Bank', null, null, $user);
            $this->fail('An overpayment should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('amount', $exception->errors());
        }

        $service->pay($assignment, 400, null, 'Transfer Bank', null, null, $user);

        try {
            $service->refund($assignment, 401, null, 'Transfer Bank', null, null, $user);
            $this->fail('A refund larger than net paid should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('amount', $exception->errors());
        }

        $this->assertSame(1, CrewPayment::query()->count());
    }

    public function test_reportable_assignments_use_job_date_and_exclude_cancelled_jobs(): void
    {
        $client = $this->createClient();
        $novemberJob = $this->createJob($client, '2026-11-30');
        $decemberJob = $this->createJob($client, '2026-12-01');
        $cancelledJob = $this->createJob($client, '2026-11-15', 'Dibatalkan');
        $crewMember = $this->createCrewMember();

        $novemberAssignment = $this->createAssignment($novemberJob, $crewMember, '2025-01-01');
        $this->createAssignment($decemberJob, $crewMember, '2026-11-15');
        $this->createAssignment($cancelledJob, $crewMember, '2026-11-15');

        $this->assertSame('2026-11-30', $novemberJob->fresh()->job_date->toDateString());
        $this->assertSame($novemberJob->id, $novemberAssignment->job->id);

        $this->assertSame(
            [$novemberAssignment->id],
            JobCrew::query()->reportable('2026-11')->pluck('id')->all()
        );
        $this->assertCount(2, JobCrew::query()->reportable('all')->get());
    }

    private function createClient(): Client
    {
        return Client::query()->create([
            'client_code' => 'CL-'.fake()->unique()->numerify('######'),
            'name' => fake()->name(),
        ]);
    }

    private function createJob(?Client $client = null, string $date = '2026-11-10', string $status = 'Terjadwal'): Job
    {
        $client ??= $this->createClient();

        return Job::query()->create([
            'job_code' => 'JOB-'.fake()->unique()->numerify('######'),
            'client_id' => $client->id,
            'title' => 'Pekerjaan Tes',
            'job_type' => 'Dokumentasi Gathering',
            'job_date' => $date,
            'transaction_amount' => 2_000_000,
            'status' => $status,
        ]);
    }

    private function createCrewMember(): CrewMember
    {
        return CrewMember::query()->create([
            'name' => fake()->unique()->name(),
            'default_position' => 'FG',
            'is_active' => true,
        ]);
    }

    private function createAssignment(Job $job, CrewMember $crewMember, string $assignedDate): JobCrew
    {
        return JobCrew::query()->create([
            'job_id' => $job->id,
            'crew_member_id' => $crewMember->id,
            'position' => 'FG',
            'fee' => 100_000,
            'assigned_date' => $assignedDate,
        ]);
    }
}
