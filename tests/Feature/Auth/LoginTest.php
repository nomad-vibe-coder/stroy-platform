<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Models\Partner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Smoke-тесты аутентификации (критерий приёмки, раздел 10 ТЗ).
 */
class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_with_valid_credentials_can_login(): void
    {
        User::factory()->admin()->create(['email' => 'admin-login@test.local']);

        $response = $this->postJson('/api/auth/login', [
            'email' => 'admin-login@test.local',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'token',
                'token_type',
                'expires_in',
                'user' => ['id', 'email', 'role', 'role_label'],
            ])
            ->assertJsonPath('user.role', 'admin');
    }

    public function test_invalid_password_is_rejected(): void
    {
        User::factory()->create(['email' => 'wrong-pass@test.local']);

        $this->postJson('/api/auth/login', [
            'email' => 'wrong-pass@test.local',
            'password' => 'not-the-password',
        ])->assertStatus(401);
    }

    public function test_unknown_email_is_rejected(): void
    {
        $this->postJson('/api/auth/login', [
            'email' => 'nobody@test.local',
            'password' => 'password',
        ])->assertStatus(401);
    }

    public function test_blocked_user_cannot_login(): void
    {
        User::factory()->blocked()->create(['email' => 'blocked@test.local']);

        $this->postJson('/api/auth/login', [
            'email' => 'blocked@test.local',
            'password' => 'password',
        ])->assertStatus(403);
    }

    public function test_every_role_can_login(): void
    {
        $partner = Partner::create([
            'name' => 'Тестовый партнёр',
            'slug' => 'test-partner-'.uniqid(),
        ]);

        $cases = [
            [Role::Admin, null],
            [Role::Partner, $partner->id],
            [Role::PartnerManager, $partner->id],
            [Role::Accountant, null],
            [Role::Client, null],
        ];

        foreach ($cases as [$role, $partnerId]) {
            $email = $role->value.'-'.uniqid().'@test.local';

            User::factory()->create([
                'role' => $role,
                'partner_id' => $partnerId,
                'email' => $email,
            ]);

            $this->postJson('/api/auth/login', [
                'email' => $email,
                'password' => 'password',
            ])
                ->assertOk()
                ->assertJsonPath('user.role', $role->value);
        }
    }

    public function test_me_requires_authentication(): void
    {
        $this->getJson('/api/auth/me')->assertStatus(401);
    }

    public function test_authenticated_user_can_get_me_and_refresh_token(): void
    {
        User::factory()->admin()->create(['email' => 'me@test.local']);

        $login = $this->postJson('/api/auth/login', [
            'email' => 'me@test.local',
            'password' => 'password',
        ])->assertOk();

        $token = $login->json('token');

        $this->withToken($token)
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'me@test.local');

        $this->withToken($token)
            ->postJson('/api/auth/refresh')
            ->assertOk()
            ->assertJsonStructure(['token']);
    }

    public function test_client_registration_creates_user_and_crm_card(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Новый Клиент',
            'email' => 'new-client@test.local',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])
            ->assertStatus(201)
            ->assertJsonPath('user.role', 'client');

        $this->assertDatabaseHas('users', [
            'email' => 'new-client@test.local',
            'role' => 'client',
        ]);

        // Карточка клиента в CRM создаётся автоматически
        $this->assertDatabaseHas('clients', [
            'email' => 'new-client@test.local',
        ]);
    }

    public function test_registration_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'dup@test.local']);

        $this->postJson('/api/auth/register', [
            'name' => 'Дубль',
            'email' => 'dup@test.local',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_login_is_rate_limited(): void
    {
        $email = 'ratelimit-'.uniqid().'@test.local';

        // 5 попыток в минуту разрешено, 6-я — 429 (лимитор по email)
        // пароль корректный по формату (min:6), но неверный
        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/api/auth/login', [
                'email' => $email,
                'password' => 'wrong-pass',
            ])->assertStatus(401);
        }

        $this->postJson('/api/auth/login', [
            'email' => $email,
            'password' => 'wrong-pass',
        ])->assertStatus(429);
    }
}
