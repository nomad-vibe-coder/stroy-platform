<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Правила расчёта комиссий (п. 5.3 ТЗ):
 *  - фиксированный процент: одна строка min_amount = 0, max_amount = null;
 *  - прогрессивная шкала: несколько строк по диапазонам суммы
 *    (min_amount → max_amount) с нарастающей ставкой rate_percent;
 *  - разные ставки по категориям: category_id;
 *  - индивидуальные правила: partner_id (партнёр)
 *    или partner_group (группа партнёров), иначе — глобальное.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commission_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->nullable()
                ->constrained('partners')->cascadeOnDelete()
                ->comment('null — правило для всех партнёров');
            $table->string('partner_group')->nullable()->index()
                ->comment('Группа партнёров (null — не задана)');
            $table->foreignId('category_id')->nullable()
                ->constrained('product_categories')->nullOnDelete()
                ->comment('null — все категории');
            $table->decimal('min_amount', 15, 2)->default(0)
                ->comment('Нижняя граница суммы сделки');
            $table->decimal('max_amount', 15, 2)->nullable()
                ->comment('Верхняя граница (null — без ограничения)');
            $table->decimal('rate_percent', 5, 2)
                ->comment('Ставка комиссии, %');
            $table->unsignedTinyInteger('priority')->default(100)
                ->comment('Меньше = выше в приоритете');
            $table->boolean('is_active')->default(true);
            $table->date('valid_from')->nullable();
            $table->date('valid_to')->nullable();
            $table->string('description')->nullable();
            $table->timestamps();

            $table->index(['partner_id', 'category_id', 'is_active']);
            $table->index(['min_amount', 'max_amount']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_rules');
    }
};
