<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const STATUS_MAP = [
        'Penawaran' => 'Nunggu DP',
        'Sedang Dikerjakan' => 'Berjalan',
        'Edit Belum Selesai' => 'Edit belum selesai',
    ];

    public function up(): void
    {
        foreach (self::STATUS_MAP as $oldStatus => $newStatus) {
            DB::table('jobs')
                ->where('status', $oldStatus)
                ->update(['status' => $newStatus]);

            DB::table('job_status_histories')
                ->where('from_status', $oldStatus)
                ->update(['from_status' => $newStatus]);

            DB::table('job_status_histories')
                ->where('to_status', $oldStatus)
                ->update(['to_status' => $newStatus]);
        }

        Schema::table('jobs', function (Blueprint $table): void {
            $table->string('status', 40)->default('Nunggu DP')->change();
        });
    }

    public function down(): void
    {
        foreach (array_flip(self::STATUS_MAP) as $newStatus => $oldStatus) {
            DB::table('jobs')
                ->where('status', $newStatus)
                ->update(['status' => $oldStatus]);

            DB::table('job_status_histories')
                ->where('from_status', $newStatus)
                ->update(['from_status' => $oldStatus]);

            DB::table('job_status_histories')
                ->where('to_status', $newStatus)
                ->update(['to_status' => $oldStatus]);
        }

        Schema::table('jobs', function (Blueprint $table): void {
            $table->string('status', 40)->default('Penawaran')->change();
        });
    }
};
