<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crew_rates', function (Blueprint $table) {
            $table->id();
            $table->string('position', 40);
            $table->foreignId('crew_member_id')->nullable()->constrained()->nullOnDelete();
            $table->string('job_type', 60)->nullable();
            $table->unsignedBigInteger('default_fee');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['position', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crew_rates');
    }
};
