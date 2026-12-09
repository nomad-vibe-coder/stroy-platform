<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

/**
 * Общие данные Inertia: пользователь, flash-сообщения, ошибки
 * валидации — доступны на каждой странице (п. 6.1 ТЗ).
 */
class HandleInertiaRequests extends Middleware
{
    /**
     * Корневой Blade-шаблон приложения.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Версия ассетов (для продления кэша при деплое).
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Данные, разделяемые со всеми страницами.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role->value,
                    'role_label' => $user->role->label(),
                    'partner_id' => $user->partner_id,
                ] : null,
            ],
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
            'errors' => function () use ($request) {
                $errors = $request->session()->get('errors');

                return $errors ? $errors->getBag('default') : null;
            },
        ]);
    }
}
