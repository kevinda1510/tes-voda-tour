<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 40)->unique();
            $table->string('name', 80);
            $table->string('description')->nullable();
            $table->json('permissions')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('role_id')->nullable()->after('id')->constrained('roles')->nullOnDelete();
            $table->string('job_title', 120)->nullable()->after('email');
            $table->string('phone', 40)->nullable()->after('job_title');
            $table->string('avatar_path')->nullable()->after('phone');
            $table->boolean('is_active')->default(true)->after('avatar_path');
            $table->boolean('two_factor_enabled')->default(false)->after('is_active');
            $table->timestamp('last_login_at')->nullable()->after('two_factor_enabled');
            $table->softDeletes();

            $table->index(['role_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['role_id', 'is_active']);
            $table->dropConstrainedForeignId('role_id');
            $table->dropColumn([
                'job_title',
                'phone',
                'avatar_path',
                'is_active',
                'two_factor_enabled',
                'last_login_at',
                'deleted_at',
            ]);
        });

        Schema::dropIfExists('roles');
    }
};
