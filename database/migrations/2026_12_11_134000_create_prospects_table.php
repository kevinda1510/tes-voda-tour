<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prospects', function (Blueprint $table): void {
            $table->id();
            $table->date('inquiry_date')->index();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('lead_source', 255)->nullable();
            $table->string('name');
            $table->string('whatsapp', 40)->nullable();
            $table->string('thread', 255)->nullable();
            $table->string('instagram', 255)->nullable();
            $table->string('facebook', 255)->nullable();
            $table->string('city', 120)->nullable();
            $table->string('product_origin', 40)->index();
            $table->text('needs');
            $table->unsignedBigInteger('estimated_amount')->default(0);
            $table->string('status', 40)->default('Lead Baru');
            $table->text('lost_reason')->nullable();
            $table->date('last_follow_up')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'inquiry_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prospects');
    }
};
