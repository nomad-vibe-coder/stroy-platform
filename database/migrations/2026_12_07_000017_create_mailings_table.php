<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * E-mail-рассылки клиентам (п. 5.1 → п. 5.5 ТЗ):
 * отправка через очередь (Laravel Queue + SMTP).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mailings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->string('title')->comment('Название для истории');
            $table->string('subject')->comment('Тема письма');
            $table->text('body')->comment('Текст письма');
            $table->json('filter')->nullable()
                ->comment('Получатели: {scope: all|my, stage_id?, source?}');
            $table->string('status', 16)->default('queued')->index()
                ->comment('queued | sending | sent | failed');
            $table->unsignedInteger('total_recipients')->default(0);
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mailings');
    }
};
