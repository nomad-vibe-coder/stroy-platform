<?php

use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DealController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\KanbanController;
use App\Http\Controllers\Api\MailingController;
use App\Http\Controllers\Api\TaskController;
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

    // Дашборд партнёра (п. 5.1 ТЗ)
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('api.dashboard');

    // CRM: клиенты (доступ по политикам: админ/партнёр/менеджер)
    Route::get('/clients', [ClientController::class, 'index'])->name('api.clients.index');
    Route::post('/clients', [ClientController::class, 'store'])->name('api.clients.store');
    Route::get('/clients/{client}', [ClientController::class, 'show'])->name('api.clients.show');
    Route::patch('/clients/{client}', [ClientController::class, 'update'])->name('api.clients.update');

    // Смена этапа (канбан, п. 5.1 ТЗ)
    Route::patch('/clients/{client}/stage', [ClientController::class, 'changeStage'])
        ->name('api.clients.stage');

    // CRM: канбан-доска
    Route::get('/kanban', [KanbanController::class, 'index'])->name('api.kanban');

    // CRM: сделки (п. 5.1 → 5.3 ТЗ)
    Route::get('/deals', [DealController::class, 'index'])->name('api.deals.index');
    Route::post('/deals', [DealController::class, 'store'])->name('api.deals.store');
    Route::get('/deals/{deal}', [DealController::class, 'show'])->name('api.deals.show');
    Route::patch('/deals/{deal}/status', [DealController::class, 'updateStatus'])
        ->name('api.deals.status');

    // CRM: задачи и напоминания (п. 5.1 ТЗ)
    Route::get('/tasks', [TaskController::class, 'index'])->name('api.tasks.index');
    Route::post('/tasks', [TaskController::class, 'store'])->name('api.tasks.store');
    Route::patch('/tasks/{task}/status', [TaskController::class, 'updateStatus'])
        ->name('api.tasks.status');

    // E-mail-рассылки (п. 5.1 → 5.5 ТЗ)
    Route::get('/mailings', [MailingController::class, 'index'])->name('api.mailings.index');
    Route::post('/mailings', [MailingController::class, 'store'])->name('api.mailings.store');
    Route::get('/mailings/{mailing}', [MailingController::class, 'show'])->name('api.mailings.show');

    // Админ-панель: пользователи и роли (только админ)
    Route::get('/admin/users', [UserController::class, 'index'])
        ->middleware('role:admin')
        ->name('api.admin.users.index');
});
