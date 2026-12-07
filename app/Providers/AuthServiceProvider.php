<?php

namespace App\Providers;

use App\Models\Client;
use App\Models\Deal;
use App\Policies\ClientPolicy;
use App\Policies\DealPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * Политики доступа моделей.
     *
     * Разграничение прав реализуется на уровне API (policies)
     * в соответствии с матрицей прав (раздел 4 ТЗ).
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Client::class => ClientPolicy::class,
        Deal::class => DealPolicy::class,
    ];

    /**
     * Регистрация политик аутентификации.
     */
    public function boot(): void
    {
        $this->registerPolicies();
    }
}
