<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_crew', function (Blueprint $table) {
            $table->string('fee_source', 20)->default('manual');
            $table->foreignId('crew_rate_id')->nullable()->constrained('crew_rates')->nullOnDelete();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('job_crew', function (Blueprint $table) {
            $table->dropForeign(['crew_rate_id']);
            $table->dropColumn(['fee_source', 'crew_rate_id', 'deleted_at']);
        });
    }
};
