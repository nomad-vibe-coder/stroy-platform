<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * QR-токены идентификации клиента (п. 5.2 ТЗ).
 *
 * Токен содержит ID клиента + криптографическую подпись (HMAC),
 * краткоживущий (TTL по умолчанию 5 минут), одноразовый
 * (used_at фиксируется при создании сделки партнёром).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qr_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients');
            $table->string('token', 64)->unique();
            $table->string('signature', 128)
                ->comment('HMAC-SHA256(client_id:token, APP_KEY)');
            $table->timestamp('expires_at')->index()
                ->comment('TTL (по умолчанию 5 минут)');
            $table->timestamp('used_at')->nullable()
                ->comment('Одноразовость: когда сканирован партнёром');
            $table->foreignId('used_deal_id')->nullable()
                ->constrained('deals')->nullOnDelete()
                ->comment('Сделка, созданная по этому QR');
            $table->string('created_ip', 45)->nullable();
            $table->timestamps();

            $table->index(['client_id', 'used_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qr_tokens');
    }
};
