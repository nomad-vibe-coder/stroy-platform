<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Пользователи всех ролей: admin, partner, partner_manager,
 * accountant, client (матрица прав — раздел 4 ТЗ).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone', 32)->nullable()->index();
            $table->string('password')->nullable()
                ->comment('Nullable: SSO-пользователи WordPress (этап 4)');
            $table->string('role', 32)->default('client')->index()
                ->comment('admin | partner | partner_manager | accountant | client');
            $table->foreignId('partner_id')->nullable()
                ->constrained('partners')->nullOnDelete()
                ->comment('Партнёрская компания для ролей partner/partner_manager');
            $table->unsignedBigInteger('wp_user_id')->nullable()->unique()
                ->comment('ID пользователя в WordPress (SSO, этап 4)');
            $table->boolean('is_active')->default(true)
                ->comment('Блокировка учётной записи');
            $table->timestamp('last_login_at')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['role', 'is_active']);
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
