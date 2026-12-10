<?php

namespace App\Services;

use App\Models\CrewMember;
use App\Models\CrewPayment;
use App\Models\CrewRate;
use App\Models\Job;
use App\Models\JobCrew;
use App\Models\User;
use App\Support\Format;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class CrewAssignmentService
{
    private const CREW_COST_WARNING_RATIO = 0.6;

    public function __construct(private readonly ActivityLogService $activityLogService) {}

    public function resolveRate(CrewMember $crewMember, string $position, ?string $jobType): ?CrewRate
    {
        if ($jobType !== null) {
            $jobSpecificMemberRate = CrewRate::query()
                ->active()
                ->where('crew_member_id', $crewMember->id)
                ->where('position', $position)
                ->where('job_type', $jobType)
                ->first();

            if ($jobSpecificMemberRate) {
                return $jobSpecificMemberRate;
            }
        }

        $memberRate = CrewRate::query()
            ->active()
            ->where('crew_member_id', $crewMember->id)
            ->where('position', $position)
            ->whereNull('job_type')
            ->first();

        if ($memberRate) {
            return $memberRate;
        }

        if ($jobType !== null) {
            $jobSpecificPositionRate = CrewRate::query()
                ->active()
                ->whereNull('crew_member_id')
                ->where('position', $position)
                ->where('job_type', $jobType)
                ->first();

            if ($jobSpecificPositionRate) {
                return $jobSpecificPositionRate;
            }
        }

        return CrewRate::query()
            ->active()
            ->whereNull('crew_member_id')
            ->where('position', $position)
            ->whereNull('job_type')
            ->first();
    }

    public function assign(
        Job $job,
        CrewMember $crewMember,
        string $position,
        ?int $fee = null,
        ?int $initialPaid = null,
        ?string $notes = null,
        ?string $assignedDate = null
    ): JobCrew {
        return DB::transaction(function () use ($job, $crewMember, $position, $fee, $initialPaid, $notes, $assignedDate): JobCrew {
            $lockedJob = Job::query()->lockForUpdate()->findOrFail($job->getKey());
            $lockedCrewMember = CrewMember::query()->lockForUpdate()->findOrFail($crewMember->getKey());

            if (! $lockedCrewMember->is_active) {
                throw ValidationException::withMessages([
                    'crew_member_id' => 'Pilih kru yang masih aktif.',
                ]);
            }

            if (! in_array($position, CrewMember::POSITIONS, true)) {
                throw ValidationException::withMessages([
                    'position' => 'Posisi kru tidak valid.',
                ]);
            }

            if ($fee !== null && $fee < 0) {
                throw ValidationException::withMessages([
                    'fee' => 'Honor kru tidak boleh bernilai negatif.',
                ]);
            }

            $duplicateExists = JobCrew::query()
                ->where('job_id', $lockedJob->id)
                ->where('crew_member_id', $lockedCrewMember->id)
                ->where('position', $position)
                ->exists();

            if ($duplicateExists) {
                throw ValidationException::withMessages([
                    'crew_member_id' => 'Kru dengan posisi tersebut sudah ditugaskan pada pekerjaan ini.',
                ]);
            }

            $rate = $fee === null
                ? $this->resolveRate($lockedCrewMember, $position, $lockedJob->job_type)
                : null;

            if ($fee === null && ! $rate) {
                throw ValidationException::withMessages([
                    'fee' => 'Tarif kru belum tersedia. Isi honor secara manual atau buat tarif kru terlebih dahulu.',
                ]);
            }

            $resolvedFee = $fee ?? (int) $rate->default_fee;
            $resolvedAssignedDate = $assignedDate ?? $lockedJob->job_date->toDateString();
            if ($initialPaid !== null && ($initialPaid < 1 || $initialPaid > $resolvedFee)) {
                throw ValidationException::withMessages([
                    'initial_paid' => 'Pembayaran awal harus lebih dari 0 dan tidak boleh melebihi honor kru.',
                ]);
            }

            $assignment = JobCrew::query()->create([
                'job_id' => $lockedJob->id,
                'crew_member_id' => $lockedCrewMember->id,
                'position' => $position,
                'fee' => $resolvedFee,
                'fee_source' => $fee === null ? 'rate_card' : 'manual',
                'crew_rate_id' => $rate?->id,
                'assigned_date' => $resolvedAssignedDate,
                'payment_status' => 'Belum Dibayar',
                'notes' => $notes,
            ]);

            if ($initialPaid !== null) {
                $assignment->crewPayments()->create([
                    'amount' => $initialPaid,
                    'paid_date' => $resolvedAssignedDate,
                    'method' => 'Transfer Bank',
                    'notes' => 'Pembayaran awal saat penugasan kru',
                    'recorded_by' => Auth::id(),
                    'type' => CrewPayment::TYPE_PAYMENT,
                ]);
            }

            $this->recalculateWithinTransaction($assignment);

            $this->activityLogService->log(
                'crew_cost_added',
                'Biaya Kru',
                "Penugasan kru {$lockedCrewMember->name} ({$position}) dibuat: ".Format::rupiah($resolvedFee),
                $assignment
            );

            if ($initialPaid !== null) {
                $this->activityLogService->log(
                    'crew_paid',
                    'Biaya Kru',
                    "Pembayaran awal kru {$lockedCrewMember->name} dicatat: ".Format::rupiah($initialPaid),
                    $assignment
                );
            }

            return $assignment;
        });
    }

    public function updateFee(JobCrew $jobCrew, int $newFee): JobCrew
    {
        return DB::transaction(function () use ($jobCrew, $newFee): JobCrew {
            $lockedAssignment = $this->lockAssignment($jobCrew);

            if ($newFee < 0) {
                throw ValidationException::withMessages([
                    'fee' => 'Honor kru tidak boleh bernilai negatif.',
                ]);
            }

            $paidAmount = $lockedAssignment->paidAmount();
            if ($newFee < $paidAmount) {
                throw ValidationException::withMessages([
                    'fee' => 'Honor baru tidak boleh lebih kecil dari jumlah yang sudah dibayar. Catat refund terlebih dahulu.',
                ]);
            }

            $oldFee = (int) $lockedAssignment->fee;
            $lockedAssignment->fee = $newFee;
            $lockedAssignment->fee_source = 'manual';
            $lockedAssignment->crew_rate_id = null;
            $lockedAssignment->save();

            $this->recalculateWithinTransaction($lockedAssignment);
            $this->activityLogService->log(
                'crew_fee_updated',
                'Biaya Kru',
                "Honor kru {$lockedAssignment->crewMember?->name} diubah: ".Format::rupiah($oldFee).' → '.Format::rupiah($newFee),
                $lockedAssignment,
                ['fee' => $oldFee],
                ['fee' => $newFee]
            );

            return $lockedAssignment;
        });
    }

    public function pay(
        JobCrew $jobCrew,
        int $amount,
        ?string $date,
        string $method,
        ?UploadedFile $proof,
        ?string $notes,
        User $by
    ): CrewPayment {
        return DB::transaction(function () use ($jobCrew, $amount, $date, $method, $proof, $notes, $by): CrewPayment {
            $lockedAssignment = $this->lockAssignment($jobCrew);

            if ($amount < 1) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal pembayaran harus lebih dari 0.',
                ]);
            }

            $remainingAmount = $lockedAssignment->remainingAmount();
            if ($amount > $remainingAmount) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal melebihi sisa honor ('.Format::rupiah($remainingAmount).').',
                ]);
            }

            $proofPath = $this->storeProof($proof);
            $payment = $lockedAssignment->crewPayments()->create([
                'amount' => $amount,
                'paid_date' => $date ?? now()->toDateString(),
                'method' => $method,
                'proof_path' => $proofPath,
                'notes' => $notes,
                'recorded_by' => $by->id,
                'type' => CrewPayment::TYPE_PAYMENT,
            ]);

            $this->recalculateWithinTransaction($lockedAssignment);
            $this->activityLogService->log(
                'crew_paid',
                'Biaya Kru',
                "Pembayaran kru {$lockedAssignment->crewMember?->name} dicatat: ".Format::rupiah($amount),
                $payment
            );

            return $payment;
        });
    }

    public function refund(
        JobCrew $jobCrew,
        int $amount,
        ?string $date,
        string $method,
        ?UploadedFile $proof,
        ?string $notes,
        User $by
    ): CrewPayment {
        return DB::transaction(function () use ($jobCrew, $amount, $date, $method, $proof, $notes, $by): CrewPayment {
            $lockedAssignment = $this->lockAssignment($jobCrew);

            if ($amount < 1) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal refund harus lebih dari 0.',
                ]);
            }

            $paidAmount = $lockedAssignment->paidAmount();
            if ($amount > $paidAmount) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal refund tidak boleh melebihi jumlah yang sudah dibayar ('.Format::rupiah($paidAmount).').',
                ]);
            }

            $proofPath = $this->storeProof($proof);
            $refund = $lockedAssignment->crewPayments()->create([
                'amount' => $amount,
                'paid_date' => $date ?? now()->toDateString(),
                'method' => $method,
                'proof_path' => $proofPath,
                'notes' => $notes,
                'recorded_by' => $by->id,
                'type' => CrewPayment::TYPE_REFUND,
            ]);

            $this->recalculateWithinTransaction($lockedAssignment);
            $this->activityLogService->log(
                'crew_refunded',
                'Biaya Kru',
                "Refund kru {$lockedAssignment->crewMember?->name} dicatat: ".Format::rupiah($amount),
                $refund
            );

            return $refund;
        });
    }

    public function remove(JobCrew $jobCrew): void
    {
        DB::transaction(function () use ($jobCrew): void {
            $lockedAssignment = $this->lockAssignment($jobCrew);

            if ($lockedAssignment->crewPayments()->exists()) {
                throw ValidationException::withMessages([
                    'job_crew' => 'Penugasan yang sudah memiliki pembayaran tidak dapat dihapus. Catat refund terlebih dahulu atau hubungi Owner.',
                ]);
            }

            $label = "{$lockedAssignment->crewMember?->name} ({$lockedAssignment->position})";
            $lockedAssignment->delete();

            $this->activityLogService->log(
                'crew_assignment_removed',
                'Biaya Kru',
                "Penugasan kru dihapus: {$label}",
                $lockedAssignment
            );
        });
    }

    public function recalculate(JobCrew $jobCrew): JobCrew
    {
        return DB::transaction(function () use ($jobCrew): JobCrew {
            $lockedAssignment = $this->lockAssignment($jobCrew);
            $oldStatus = $lockedAssignment->payment_status;
            $oldPaidAt = $lockedAssignment->paid_at;
            $this->recalculateWithinTransaction($lockedAssignment);

            if ($oldStatus !== $lockedAssignment->payment_status || $oldPaidAt !== $lockedAssignment->paid_at) {
                $this->activityLogService->log(
                    'crew_payment_status_recalculated',
                    'Biaya Kru',
                    "Status pembayaran kru {$lockedAssignment->crewMember?->name} direkonsiliasi menjadi {$lockedAssignment->payment_status}.",
                    $lockedAssignment,
                    ['payment_status' => $oldStatus],
                    ['payment_status' => $lockedAssignment->payment_status]
                );
            }

            return $lockedAssignment;
        });
    }

    public function crewCostRatioWarning(Job $job): ?string
    {
        $transactionAmount = (int) $job->transaction_amount;
        if ($transactionAmount <= 0) {
            return null;
        }

        $ratio = $job->totalCrewCost() / $transactionAmount;
        if ($ratio <= self::CREW_COST_WARNING_RATIO) {
            return null;
        }

        return 'Biaya kru sudah melebihi 60% dari nominal transaksi ('.Format::percent($ratio * 100).').';
    }

    private function lockAssignment(JobCrew $jobCrew): JobCrew
    {
        return JobCrew::query()
            ->with('crewMember')
            ->whereKey($jobCrew->getKey())
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function recalculateWithinTransaction(JobCrew $jobCrew): void
    {
        $paidAmount = $jobCrew->paidAmount();
        $newStatus = match (true) {
            $paidAmount <= 0 => 'Belum Dibayar',
            $paidAmount < (int) $jobCrew->fee => 'Dibayar Sebagian',
            default => 'Lunas',
        };

        $jobCrew->payment_status = $newStatus;
        $jobCrew->paid_at = $newStatus === 'Lunas'
            ? ($jobCrew->paid_at ?? now())
            : null;
        $jobCrew->save();
    }

    private function storeProof(?UploadedFile $proof): ?string
    {
        if ($proof === null) {
            return null;
        }

        $proofPath = $proof->store('proofs/crew', 'local');
        if ($proofPath === false) {
            throw new RuntimeException('Bukti pembayaran kru tidak dapat disimpan.');
        }

        return $proofPath;
    }
}
