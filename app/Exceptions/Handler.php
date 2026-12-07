<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * Поля, которые не должны попадать в flash-сообщения.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Регистрация обработчиков исключений приложения.
     */
    public function register(): void
    {
        // Ошибки API всегда отдаются в формате JSON (401/403/422 и т.д.)
        $this->renderable(function (\Illuminate\Auth\AuthenticationException $e, $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            return null;
        });

        // Ошибки JWT (истёк/недействителен токен) → 401 JSON
        $this->renderable(function (\PhpOpenSourceSaver\JwtAuth\Exceptions\JWTException $e, $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 401);
            }

            return null;
        });
    }
}
