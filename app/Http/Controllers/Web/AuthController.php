<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\Client;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Вход/выход и регистрация клиента для веб-интерфейса (сессия).
 *
 * JWT остаётся для API (п. 6.1 ТЗ); веб работает на стандартной
 * session-аутентификации Inertia.
 */
class AuthController extends Controller
{
    /**
     * Страница входа.
     */
    public function showLogin(): Response
    {
        return Inertia::render('Auth/Login');
    }

    /**
     * Вход по email и паролю.
     */
    public function login(LoginRequest $request): RedirectResponse
    {
        $remember = $request->boolean('remember');

        if (! Auth::attempt($request->validated(), $remember)) {
            throw ValidationException::withMessages([
                'email' => 'Неверный email или пароль.',
            ]);
        }

        $user = Auth::user();

        // Активность учётной записи (п. 5.4 ТЗ)
        if (! $user->isActive()) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'Учётная запись заблокирована. Обратитесь к администратору.',
            ]);
        }

        $request->session()->regenerate();

        AuditLogger::log('auth.login', $user);

        return redirect()->intended('/dashboard');
    }

    /**
     * Страница регистрации клиента.
     */
    public function showRegister(): Response
    {
        return Inertia::render('Auth/Register');
    }

    /**
     * Регистрация клиента: пользователь + карточка в CRM (п. 5.2 ТЗ).
     */
    public function register(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => \Illuminate\Support\Facades\Hash::make($data['password']),
            'role' => \App\Enums\Role::Client,
            'is_active' => true,
        ]);

        Client::create([
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'source' => 'website',
            'created_by' => $user->id,
        ]);

        AuditLogger::log('auth.register', $user, null, ['email' => $user->email]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    /**
     * Выход из системы.
     */
    public function logout(Request $request): RedirectResponse
    {
        AuditLogger::log('auth.logout', $request->user());

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
