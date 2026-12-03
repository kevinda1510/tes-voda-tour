<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table): void {
            $table->id();
            $table->string('client_code', 30)->unique();
            $table->string('name');
            $table->string('whatsapp', 40)->nullable()->index();
            $table->string('email')->nullable()->index();
            $table->string('city', 100)->nullable()->index();
            $table->text('address')->nullable();
            $table->string('lead_source', 60)->nullable()->index();
            $table->string('lead_type', 40)->default('Inbound');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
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
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
        Schema::dropIfExists('clients');
    }
};
