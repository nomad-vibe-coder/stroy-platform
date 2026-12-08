<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Админ-панель: управление пользователями и ролями (п. 5.4 ТЗ).
 *
 * Доступ: только role:admin (middleware).
 */
class UserController extends Controller
{
    /**
     * Список пользователей (для администратора).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = User::query()->with('partner:id,name');

        if ($role = trim((string) $request->query('role'))) {
            $query->where('role', $role);
        }

        if ($search = trim((string) $request->query('q'))) {
            $operator = $query->getQuery()->getConnection()->getDriverName() === 'pgsql'
                ? 'ilike'
                : 'like';

            $query->where(function ($q) use ($search, $operator) {
                $q->where('name', $operator, "%{$search}%")
                    ->orWhere('email', $operator, "%{$search}%");
            });
        }

        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        return UserResource::collection(
            $query->orderBy('id')->paginate($perPage)
        );
    }
}
