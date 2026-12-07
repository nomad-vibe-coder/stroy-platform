<?php

use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\HealthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Все маршруты за префиксом /api. Аутентификация — JWT (guard api).
| Разграничение прав: middleware role:* + policies (раздел 4 ТЗ).
|
*/

// --- Публичные ---
Route::get('/health', HealthController::class)->name('api.health');

Route::post('/auth/login', [AuthController::class, 'login'])
    ->middleware('throttle:login')
    ->name('api.auth.login');

Route::post('/auth/register', [AuthController::class, 'register'])
    ->name('api.auth.register');

// --- Требуют аутентификации (JWT) ---
Route::middleware('auth:api')->group(function () {

    // Аутентификация
    Route::get('/auth/me', [AuthController::class, 'me'])->name('api.auth.me');
    Route::post('/auth/refresh', [AuthController::class, 'refresh'])->name('api.auth.refresh');
    Route::post('/auth/logout', [AuthController::class, 'logout'])->name('api.auth.logout');

    // CRM: клиенты (доступ по политикам: админ/партнёр/менеджер)
    Route::get('/clients', [ClientController::class, 'index'])->name('api.clients.index');
    Route::get('/clients/{client}', [ClientController::class, 'show'])->name('api.clients.show');

    // Админ-панель: пользователи и роли (только админ)
    Route::get('/admin/users', [UserController::class, 'index'])
        ->middleware('role:admin')
        ->name('api.admin.users.index');
});
