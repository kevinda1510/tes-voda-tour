<?php

namespace App\Console\Commands;

use App\Models\JobCrew;
use App\Services\CrewAssignmentService;
use App\Support\Format;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

#[Signature('crew:reconcile {--fix : Recalculate status and paid_at for inconsistent assignments}')]
#[Description('Recalculate crew payment statuses from the payment and refund ledger')]
class ReconcileCrewPayments extends Command
{
    public function handle(CrewAssignmentService $crewAssignmentService): int
    {
        $fix = (bool) $this->option('fix');
        $checked = 0;
        $issuesFound = 0;
        $recalculated = 0;

        JobCrew::query()
            ->with('crewPayments')
            ->orderBy('id')
            ->chunkById(100, function (Collection $assignments) use ($crewAssignmentService, $fix, &$checked, &$issuesFound, &$recalculated): void {
                foreach ($assignments as $assignment) {
                    $checked++;
                    $expectedStatus = $assignment->calculatedPaymentStatus();
                    $shouldHavePaidAt = $expectedStatus === 'Lunas';
                    $statusMismatch = $assignment->payment_status !== $expectedStatus
                        || ($shouldHavePaidAt && $assignment->paid_at === null)
                        || (! $shouldHavePaidAt && $assignment->paid_at !== null);
                    $ledgerMismatch = $assignment->payment_status === 'Lunas'
                        && $assignment->paidAmount() !== (int) $assignment->fee;

                    if (! $statusMismatch && ! $ledgerMismatch) {
                        continue;
                    }

                    $issuesFound++;
                    $issues = [];
                    if ($statusMismatch) {
                        $issues[] = "status {$assignment->payment_status}; seharusnya {$expectedStatus}";
                    }
                    if ($ledgerMismatch) {
                        $issues[] = 'nilai ledger bersih '.Format::rupiah($assignment->paidAmount())
                            .' tidak sama dengan honor '.Format::rupiah((int) $assignment->fee);
                    }
                    $this->line("Penugasan #{$assignment->id}: ".implode('; ', $issues).'.');

                    if ($fix) {
                        $crewAssignmentService->recalculate($assignment);
                        $recalculated++;
                    }
                }
            });

        $this->components->info("{$checked} penugasan diperiksa; {$issuesFound} masalah ditemukan.");
        if ($fix) {
            $this->components->info("{$recalculated} status penugasan dihitung ulang; ledger pembayaran tidak diubah.");
        } elseif ($issuesFound > 0) {
            $this->components->info('Jalankan kembali dengan --fix untuk menghitung ulang status.');
        }

        return self::SUCCESS;
    }
}
