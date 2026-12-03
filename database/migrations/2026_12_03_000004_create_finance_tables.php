<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->string('payment_code', 30)->unique();
            $table->foreignId('job_id')->constrained('jobs')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->date('payment_date')->index();
            $table->unsignedBigInteger('amount');
            $table->string('payment_stage', 60)->nullable();
            $table->string('method', 40)->default('Transfer Bank');
            $table->string('proof_path')->nullable();
            $table->string('verification_status', 40)->default('Terverifikasi')->index();
            $table->boolean('is_overpayment_confirmed')->default(false);
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['job_id', 'payment_date']);
        });

        Schema::create('crew_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('job_crew_id')->constrained('job_crew')->cascadeOnDelete();
            $table->unsignedBigInteger('amount');
            $table->date('paid_date')->index();
            $table->string('method', 40)->default('Transfer Bank');
            $table->string('proof_path')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('operational_expenses', function (Blueprint $table): void {
            $table->id();
            $table->string('expense_code', 30)->unique();
            $table->foreignId('job_id')->nullable()->constrained('jobs')->nullOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->date('expense_date')->index();
            $table->string('name');
            $table->string('category', 60)->index();
            $table->unsignedBigInteger('amount');
            $table->string('proof_path')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['category', 'expense_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operational_expenses');
        Schema::dropIfExists('crew_payments');
        Schema::dropIfExists('payments');
    }
};
