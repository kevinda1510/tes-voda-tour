<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jobs', function (Blueprint $table): void {
            $table->id();
            $table->string('job_code', 30)->unique();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('title');
            $table->string('job_type', 60)->index();
            $table->date('job_date')->index();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('city', 100)->nullable()->index();
            $table->string('location')->nullable();
            $table->text('needs_detail')->nullable();
            $table->unsignedBigInteger('transaction_amount')->default(0);
            $table->string('status', 40)->default('Penawaran')->index();
            $table->string('preparation_status', 40)->default('Belum Disiapkan')->index();
            $table->text('cancellation_reason')->nullable();
            $table->text('editing_notes')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['client_id', 'job_date']);
            $table->index(['status', 'job_date']);
        });

        Schema::table('leads', function (Blueprint $table): void {
            $table->foreign('converted_job_id')->references('id')->on('jobs')->nullOnDelete();
        });

        Schema::create('job_status_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('job_id')->constrained('jobs')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('crew_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('default_position', 40)->default('FG');
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique('name');
        });

        Schema::create('job_crew', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('job_id')->constrained('jobs')->cascadeOnDelete();
            $table->foreignId('crew_member_id')->constrained('crew_members')->cascadeOnDelete();
            $table->string('position', 40)->index();
            $table->unsignedBigInteger('fee')->default(0);
            $table->date('assigned_date')->index();
            $table->string('payment_status', 40)->default('Belum Dibayar')->index();
            $table->timestamp('paid_at')->nullable();
            $table->string('proof_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['job_id', 'crew_member_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_crew');
        Schema::dropIfExists('crew_members');
        Schema::dropIfExists('job_status_histories');

        Schema::table('leads', function (Blueprint $table): void {
            $table->dropForeign(['converted_job_id']);
        });

        Schema::dropIfExists('jobs');
    }
};
