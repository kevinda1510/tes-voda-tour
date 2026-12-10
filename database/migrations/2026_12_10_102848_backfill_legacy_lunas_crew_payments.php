<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            DB::table('job_crew')
                ->where('payment_status', 'Lunas')
                ->whereNotExists(static function ($query): void {
                    $query->selectRaw('1')
                        ->from('crew_payments')
                        ->whereColumn('crew_payments.job_crew_id', 'job_crew.id');
                })
                ->orderBy('id')
                ->chunkById(100, static function ($assignments): void {
                    foreach ($assignments as $assignment) {
                        DB::table('crew_payments')->insert([
                            'job_crew_id' => $assignment->id,
                            'amount' => $assignment->fee,
                            'paid_date' => Carbon::parse($assignment->paid_at ?? $assignment->assigned_date)->toDateString(),
                            'method' => 'Transfer Bank',
                            'notes' => 'Backfill migrasi',
                            'recorded_by' => null,
                            'type' => 'payment',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                });
        });
    }

    public function down(): void
    {
        // Keep the reconstructed ledger entries to preserve financial history on rollback.
    }
};
