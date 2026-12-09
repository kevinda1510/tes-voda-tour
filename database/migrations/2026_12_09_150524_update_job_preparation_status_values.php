<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const LEGACY_PREPARATION_STATUSES = [
        'Belum Disiapkan' => 'Belum Ploting Kru',
        'Sedang Dipersiapkan' => 'Belum Ploting Kru',
    ];

    public function up(): void
    {
        foreach (self::LEGACY_PREPARATION_STATUSES as $oldStatus => $newStatus) {
            DB::table('jobs')
                ->where('preparation_status', $oldStatus)
                ->update(['preparation_status' => $newStatus]);
        }

        Schema::table('jobs', function (Blueprint $table): void {
            $table->string('preparation_status', 40)->default('Belum Ploting Kru')->change();
        });
    }

    public function down(): void
    {
        // The two old incomplete statuses now share one value, so rollback can only restore their common state.
        DB::table('jobs')
            ->where('preparation_status', 'Belum Ploting Kru')
            ->update(['preparation_status' => 'Belum Disiapkan']);

        Schema::table('jobs', function (Blueprint $table): void {
            $table->string('preparation_status', 40)->default('Belum Disiapkan')->change();
        });
    }
};
