<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Движения бонусов клиента (ЛК клиента, п. 5.2 ТЗ).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bonuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients');
            $table->foreignId('deal_id')->nullable()
                ->constrained('deals')->nullOnDelete()
                ->comment('Сделка-источник начисления');
            $table->string('type', 16)
                ->comment('accrual | spend | adjustment');
            $table->decimal('amount', 15, 2)->comment('Сумма движения');
            $table->decimal('balance_after', 15, 2)->nullable()
                ->comment('Баланс после движения (контрольная точка)');
            $table->string('description')->nullable();
            $table->foreignId('created_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('expires_at')->nullable()
                ->comment('Срок действия бонуса (если ограничен)');
            $table->timestamps();

            $table->index(['client_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bonuses');
    }
};
