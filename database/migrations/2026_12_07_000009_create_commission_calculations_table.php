<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Начисления комиссий: одно начисление = одна сделка (unique deal_id).
 *
 * Статус: pending (рассчитано) → paid (выплачено) | cancelled.
 * Начисление создаётся после подтверждения сделки (п. 5.3 ТЗ).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_calculations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deal_id')->unique()->constrained('deals');
            $table->foreignId('partner_id')->constrained('partners');
            $table->foreignId('rule_id')->nullable()
                ->constrained('commission_rules')->nullOnDelete()
                ->comment('Применённое правило (null — если правило не найдено)');
            $table->decimal('base_amount', 15, 2)->comment('Сумма сделки');
            $table->decimal('rate_percent', 5, 2)->comment('Применённая ставка, %');
            $table->decimal('commission_amount', 15, 2)->comment('Начислено');
            $table->string('status', 16)->default('pending')->index()
                ->comment('pending | paid | cancelled');
            $table->foreignId('payout_id')->nullable()
                ->constrained('payouts')->nullOnDelete();
            $table->timestamp('calculated_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['partner_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_calculations');
    }
};
