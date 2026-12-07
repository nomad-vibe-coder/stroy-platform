<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Команды, определенные в приложении.
     *
     * @var array<class-string>
     */
    protected $commands = [];

    /**
     * Определение команд, которые должны быть выполнены по расписанию.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Ежедневное резервное копирование БД (п. 6.3 ТЗ) —
        // внешний скрипт бэкапа запускается по cron на сервере,
        // здесь — точка расширения для будущих регламентных задач.
        // $schedule->command('backup:run')->dailyAt('03:00');
    }

    /**
     * Регистрация команд приложения.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
