<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ограничение маршрута ролями пользователей.
 *
 * Использование:
 *   Route::get('/admin', ...)->middleware('role:admin');
 *   Route::get('/deals', ...)->middleware('role:admin,partner,partner_manager');
 *
 * Матрица прав — раздел 4 ТЗ. Дополнительно к middleware права
 * проверяются на уровне API через policies (см. AuthServiceProvider).
 */
class EnsureRole
{
    /**
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles  Допустимые роли (значения App\Enums\Role)
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $allowed = array_values(array_filter(array_map(
            static fn (string $role) => Role::tryFrom(trim($role)),
            $roles
        )));

        if (! in_array($user->role, $allowed, true)) {
            return response()->json([
                'message' => 'Forbidden: insufficient role.',
                'required' => array_map(static fn (Role $role) => $role->value, $allowed),
            ], 403);
        }

        return $next($request);
    }
}
