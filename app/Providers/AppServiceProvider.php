<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Регистрация сервисов приложения.
     */
    public function register(): void
    {
        //
    }

    /**
     * Инициализация сервисов приложения.
     */
    public function boot(): void
    {
        // Адаптивная пагинация (mobile-first интерфейс)
        Paginator::useBootstrapFive();
    }
}
