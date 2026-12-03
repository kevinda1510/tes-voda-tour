<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table): void {
            $table->id();
            $table->string('task_code', 30)->unique();
            $table->foreignId('job_id')->nullable()->constrained('jobs')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('priority', 20)->default('Sedang')->index();
            $table->string('status', 40)->default('Belum Dikerjakan')->index();
            $table->unsignedTinyInteger('progress_percent')->default(0);
            $table->date('due_date')->nullable()->index();
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_archived')->default(false)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('task_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('is_primary')->default(true);
            $table->timestamps();

            $table->unique(['task_id', 'user_id']);
        });

        Schema::create('routine_tasks', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('frequency', 40)->default('Harian');
            $table->string('active_days', 80)->default('Senin - Jumat');
            $table->string('due_time', 20)->default('09.00 WIB');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'is_active']);
        });

        Schema::create('daily_checklists', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('routine_task_id')->constrained('routine_tasks')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('checklist_date')->index();
            $table->boolean('is_completed')->default(false);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['routine_task_id', 'user_id', 'checklist_date'], 'daily_checklist_unique');
        });

        Schema::create('daily_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->date('report_date')->index();
            $table->string('task_type', 40)->default('Rutinan')->index();
            $table->text('description');
            $table->date('due_date')->nullable();
            $table->boolean('is_on_time')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'report_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_reports');
        Schema::dropIfExists('daily_checklists');
        Schema::dropIfExists('routine_tasks');
        Schema::dropIfExists('task_assignments');
        Schema::dropIfExists('tasks');
    }
};
