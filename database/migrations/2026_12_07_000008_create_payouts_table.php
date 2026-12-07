<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Выплаты партнёрам (реестр выплат, отчёты п. 5.3 ТЗ).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained('partners');
            $table->decimal('amount', 15, 2);
            $table->date('period_from')->comment('Начало периода');
            $table->date('period_to')->comment('Конец периода');
            $table->string('status', 16)->default('draft')->index()
                ->comment('draft | approved | paid | cancelled');
            $table->string('document_number')->nullable()
                ->comment('Номер платёжного документа');
            $table->text('comment')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('created_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['partner_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payouts');
    }
};
