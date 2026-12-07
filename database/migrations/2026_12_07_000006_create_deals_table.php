<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Сделки — зафиксированные продажи партнёров клиентам
 * (сумма, категория, дата, источник), раздел 3 ТЗ.
 *
 * Источник: qr | manual | import (п. 5.1).
 * Статус: new → confirmed → paid → closed / cancelled (п. 5.3).
 * Сделки не удаляются — только меняют статус.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients');
            $table->foreignId('partner_id')->constrained('partners');
            $table->foreignId('manager_id')->nullable()
                ->constrained('users')->nullOnDelete()
                ->comment('Менеджер партнёра, создавший сделку');
            $table->foreignId('category_id')->nullable()
                ->constrained('product_categories')->nullOnDelete();
            $table->decimal('amount', 15, 2)->comment('Сумма сделки');
            $table->date('deal_date')->index();
            $table->string('source', 16)->default('manual')
                ->comment('qr | manual | import');
            $table->string('status', 16)->default('new')->index()
                ->comment('new | confirmed | paid | closed | cancelled');
            $table->text('comment')->nullable();
            $table->string('qr_payload')->nullable()
                ->comment('Данные QR-токена при источнике qr');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('created_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['partner_id', 'status']);
            $table->index(['client_id', 'status']);
            $table->index(['status', 'deal_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deals');
    }
};
