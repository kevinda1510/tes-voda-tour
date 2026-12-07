<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->timestamp('accepted_at')->nullable()->after('completed_at');
            $table->string('status', 40)->default('Belum Diproses')->change();
        });

        DB::table('tasks')
            ->whereIn('status', ['Belum Dikerjakan', 'Ditunda'])
            ->update([
                'status' => 'Belum Diproses',
                'progress_percent' => 0,
            ]);

        DB::table('tasks')
            ->where('status', 'Sedang Dikerjakan')
            ->update(['status' => 'Sedang Diproses']);

        DB::table('tasks')
            ->whereIn('id', DB::table('task_assignments')->select('task_id'))
            ->update(['accepted_at' => DB::raw('created_at')]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('tasks')
            ->where('status', 'Belum Diproses')
            ->update(['status' => 'Belum Dikerjakan']);

        DB::table('tasks')
            ->where('status', 'Sedang Diproses')
            ->update(['status' => 'Sedang Dikerjakan']);

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn('accepted_at');
            $table->string('status', 40)->default('Belum Dikerjakan')->change();
        });
    }
};
