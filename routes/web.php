<?php

use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\ClientController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\DealController;
use App\Http\Controllers\Web\KanbanController;
use App\Http\Controllers\Web\MailingController;
use App\Http\Controllers\Web\TaskController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Веб-интерфейс на Vue 3 + Inertia (п. 6.1 ТЗ): session-аутентификация,
| JWT остаётся для API. Экраны Этапа 2: дашборд, клиенты, канбан,
| сделки, задачи, рассылки (разделы 5.1–5.5 ТЗ).
|
*/

// --- Публичные ---
Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.attempt');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.attempt');
});

// --- Требуют аутентификации (сессия) ---
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Дашборд партнёра (п. 5.1 ТЗ)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // CRM: клиенты (п. 5.1 ТЗ)
    Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
    Route::post('/clients', [ClientController::class, 'store'])->name('clients.store');
    Route::get('/clients/{client}', [ClientController::class, 'show'])->name('clients.show');
    Route::patch('/clients/{client}', [ClientController::class, 'update'])->name('clients.update');
    Route::patch('/clients/{client}/stage', [ClientController::class, 'changeStage'])->name('clients.stage');

    // Канбан-доска (п. 2, 5.1 ТЗ)
    Route::get('/kanban', [KanbanController::class, 'index'])->name('kanban');

    // Сделки (п. 5.1 → 5.3 ТЗ)
    Route::get('/deals', [DealController::class, 'index'])->name('deals.index');
    Route::post('/deals', [DealController::class, 'store'])->name('deals.store');
    Route::patch('/deals/{deal}/status', [DealController::class, 'updateStatus'])->name('deals.status');

    // Задачи и напоминания (п. 5.1 ТЗ)
    Route::get('/tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::patch('/tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.status');

    // E-mail-рассылки (п. 5.1 → 5.5 ТЗ)
    Route::get('/mailings', [MailingController::class, 'index'])->name('mailings.index');
    Route::post('/mailings', [MailingController::class, 'store'])->name('mailings.store');
});
