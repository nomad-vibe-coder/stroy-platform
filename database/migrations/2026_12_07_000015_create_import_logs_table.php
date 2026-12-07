<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Журнал импорта CSV с логом ошибок строк (п. 5.4 ТЗ):
 * импорт клиентов и сделок, валидация, лог ошибок.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->string('entity', 32)
                ->comment('clients | deals');
            $table->string('file_name')->nullable();
            $table->string('status', 16)->default('processing')->index()
                ->comment('processing | completed | failed');
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('imported_rows')->default(0);
            $table->unsignedInteger('failed_rows')->default(0);
            $table->json('errors')->nullable()
                ->comment('[{row, column, message}, ...]');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_logs');
    }
};
