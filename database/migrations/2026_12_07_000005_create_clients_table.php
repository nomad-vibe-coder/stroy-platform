<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Клиенты (карточки CRM) + история смены этапов строительства.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()
                ->constrained('users')->nullOnDelete()
                ->comment('Учётная запись ЛК (если зарегистрирован)');
            $table->string('name');
            $table->string('email')->nullable()->index();
            $table->string('phone', 32)->nullable()->index();
            $table->foreignId('stage_id')->nullable()
                ->constrained('construction_stages')->nullOnDelete()
                ->comment('Текущий этап (ведёт партнёр/админ, клиент читает)');
            $table->string('source', 32)->default('manual')
                ->comment('website | import | partner | qr');
            $table->foreignId('assigned_partner_id')->nullable()
                ->constrained('partners')->nullOnDelete();
            $table->foreignId('assigned_manager_id')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->date('last_purchase_at')->nullable()->index()
                ->comment('Последняя покупка (фильтр списка, п. 5.1)');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['assigned_partner_id', 'stage_id']);
            $table->index(['assigned_manager_id', 'stage_id']);
        });

        Schema::create('client_stage_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('from_stage_id')->nullable()
                ->constrained('construction_stages')->nullOnDelete();
            $table->foreignId('to_stage_id')
                ->constrained('construction_stages')->nullOnDelete();
            $table->foreignId('changed_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->string('comment')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index('client_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_stage_history');
        Schema::dropIfExists('clients');
    }
};
