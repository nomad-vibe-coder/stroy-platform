<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\Client;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Аутентификация через JWT (п. 6.1 ТЗ).
 *
 * Роли: admin, partner, partner_manager, accountant, client —
 * вход одинаков для всех, разграничение — по ролям (см. EnsureRole,
 * policies).
 */
class AuthController extends Controller
{
    /**
     * Вход: email + пароль → JWT.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $token = auth('api')->attempt($request->validated());

        if (! $token) {
            return response()->json([
                'message' => 'Неверный email или пароль.',
            ], 401);
        }

        /** @var User $user */
        $user = auth('api')->user();

        // Блокировка учётной записи (п. 5.4 ТЗ: блокировка пользователей)
        if (! $user->isActive()) {
            auth('api')->logout();

            return response()->json([
                'message' => 'Учётная запись заблокирована. Обратитесь к администратору.',
            ], 403);
        }

        $user->forceFill(['last_login_at' => now()])->save();

        AuditLogger::log('auth.login', $user);

        return response()->json([
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->getTTL() * 60,
            'user' => new UserResource($user),
        ]);
    }

    /**
     * Регистрация клиента (ЛК клиента, п. 5.2 ТЗ).
     *
     * Роль всегда client; партнёра клиенту назначает CRM/администратор.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'role' => Role::Client,
            'is_active' => true,
        ]);

        // Карточка клиента в CRM (создаётся без партнёра — закрепит админ)
        Client::create([
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'source' => 'website',
            'created_by' => $user->id,
        ]);

        $token = auth('api')->login($user);

        AuditLogger::log('auth.register', $user, null, ['email' => $user->email]);

        return response()->json([
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->getTTL() * 60,
            'user' => new UserResource($user),
        ], 201);
    }

    /**
     * Текущий аутентифицированный пользователь.
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => new UserResource($request->user()),
        ]);
    }

    /**
     * Обновление JWT (продление сессии).
     */
    public function refresh(): JsonResponse
    {
        $token = auth('api')->refresh();

        return response()->json([
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->getTTL() * 60,
        ]);
    }

    /**
     * Выход (инвалидация текущего токена).
     */
    public function logout(): JsonResponse
    {
        auth('api')->logout();

        return response()->json([
            'message' => 'Выход выполнен.',
        ]);
    }
}
