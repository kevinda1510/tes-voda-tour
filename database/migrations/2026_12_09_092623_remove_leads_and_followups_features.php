<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::dropIfExists('lead_followups');
        Schema::dropIfExists('leads');

        Schema::table('clients', function (Blueprint $table): void {
            $table->dropIndex(['lead_source']);
            $table->dropColumn(['lead_source', 'lead_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table): void {
            $table->string('lead_source', 60)->nullable()->index();
            $table->string('lead_type', 40)->default('Inbound');
        });

        Schema::create('leads', function (Blueprint $table): void {
            $table->id();
            $table->string('lead_code', 30)->unique();
            $table->string('name');
            $table->string('whatsapp', 40)->nullable()->index();
            $table->string('email')->nullable();
            $table->date('entered_at')->index();
            $table->string('lead_source', 60)->nullable()->index();
            $table->string('lead_type', 40)->default('Inbound');
            $table->text('needs');
            $table->unsignedBigInteger('estimated_amount')->default(0);
            $table->foreignId('pic_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 40)->default('Leads Baru')->index();
            $table->text('notes')->nullable();
            $table->foreignId('converted_client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->unsignedBigInteger('converted_job_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['status', 'entered_at']);
        });

        Schema::table('leads', function (Blueprint $table): void {
            $table->foreign('converted_job_id')->references('id')->on('jobs')->nullOnDelete();
        });

        Schema::create('lead_followups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lead_id')->nullable()->constrained('leads')->cascadeOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('clients')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('scheduled_at')->index();
            $table->string('status', 40)->default('Follow Up')->index();
            $table->string('priority', 20)->default('Sedang');
            $table->string('board_column', 40)->default('Perlu dihubungi')->index();
            $table->text('notes');
            $table->text('result')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }
};
