<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Задачи и напоминания CRM (п. 5.1 ТЗ): создание, срок,
 * статус, привязка к клиенту; список просроченных.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->nullable()
                ->constrained('clients')->nullOnDelete();
            $table->foreignId('partner_id')->nullable()
                ->constrained('partners')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()
                ->constrained('users')->nullOnDelete()
                ->comment('Исполнитель (менеджер партнёра)');
            $table->foreignId('created_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('due_date')->nullable()->index()
                ->comment('Срок (для списка просроченных)');
            $table->string('status', 16)->default('open')->index()
                ->comment('open | in_progress | done | cancelled');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['assigned_to', 'status']);
            $table->index(['client_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
