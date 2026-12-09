<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;

class Authenticate extends Middleware
{
    /**
     * Куда перенаправлять неаутентифицированных пользователей.
     *
     * API всегда отвечает 401 JSON (см. Exceptions\Handler),
     * поэтому редирект не используется.
     *
     * @param  mixed  $request
     */
    protected function redirectTo($request): ?string
    {
        // API-запросы получают 401 JSON, веб — редирект на вход
        return $request->expectsJson() ? null : '/login';
    }
}
