<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('crew_payments', function (Blueprint $table): void {
            $table->dropForeign(['job_crew_id']);
            $table->string('type', 10)->default('payment');
            $table->index(['job_crew_id', 'type']);
            $table->foreign('job_crew_id')->references('id')->on('job_crew')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('crew_payments')->where('type', 'refund')->exists()) {
            throw new RuntimeException('Migrasi tidak dapat di-rollback selama terdapat refund pembayaran kru.');
        }

        Schema::table('crew_payments', function (Blueprint $table): void {
            $table->dropIndex(['job_crew_id', 'type']);
            $table->dropForeign(['job_crew_id']);
            $table->dropColumn('type');
            $table->foreign('job_crew_id')->references('id')->on('job_crew')->cascadeOnDelete();
        });
    }
};
