<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Client;
use App\Models\Partner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Smoke-тесты матрицы прав (раздел 4 ТЗ, критерий приёмки 10).
 *
 * Проверяется разграничение на уровне API: middleware role:*
 * + policies.
 */
class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    private function loginAs(User $user): string
    {
        return $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])
            ->assertOk()
            ->json('token');
    }

    private function makePartner(): Partner
    {
        return Partner::create([
            'name' => 'Партнёр '.uniqid(),
            'slug' => 'partner-'.uniqid(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Список клиентов CRM
    |--------------------------------------------------------------------------
    */

    public function test_guest_cannot_list_clients(): void
    {
        $this->getJson('/api/clients')->assertStatus(401);
    }

    public function test_client_role_is_forbidden_from_crm_clients(): void
    {
        $token = $this->loginAs(User::factory()->create(['role' => Role::Client]));

        $this->withToken($token)->getJson('/api/clients')->assertStatus(403);
    }

    public function test_accountant_role_is_forbidden_from_crm_clients(): void
    {
        $token = $this->loginAs(User::factory()->accountant()->create());

        $this->withToken($token)->getJson('/api/clients')->assertStatus(403);
    }

    public function test_admin_sees_all_clients(): void
    {
        $partnerA = $this->makePartner();
        $partnerB = $this->makePartner();

        Client::factory()->forPartner($partnerA->id)->create();
        Client::factory()->forPartner($partnerB->id)->create();

        $token = $this->loginAs(User::factory()->admin()->create());

        $this->withToken($token)
            ->getJson('/api/clients')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_partner_sees_only_company_clients(): void
    {
        $partnerA = $this->makePartner();
        $partnerB = $this->makePartner();

        Client::factory()->forPartner($partnerA->id)->create();
        Client::factory()->forPartner($partnerA->id)->create();
        Client::factory()->forPartner($partnerB->id)->create();

        $token = $this->loginAs(
            User::factory()->partner()->create(['partner_id' => $partnerA->id])
        );

        $this->withToken($token)
            ->getJson('/api/clients')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_partner_manager_sees_only_assigned_clients(): void
    {
        $partner = $this->makePartner();
        $manager = User::factory()->partnerManager()->create(['partner_id' => $partner->id]);
        $otherManager = User::factory()->partnerManager()->create(['partner_id' => $partner->id]);

        Client::factory()->forManager($manager->id)->create();
        Client::factory()->forManager($otherManager->id)->create();
        Client::factory()->forPartner($partner->id)->create(); // без менеджера

        $token = $this->loginAs($manager);

        $this->withToken($token)
            ->getJson('/api/clients')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_partner_without_company_sees_nothing(): void
    {
        // Клиент без партнёра не должен попасть в выборку
        Client::factory()->create();

        $token = $this->loginAs(
            User::factory()->partner()->create(['partner_id' => null])
        );

        $this->withToken($token)
            ->getJson('/api/clients')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    /*
    |--------------------------------------------------------------------------
    | Карточка клиента (policy view)
    |--------------------------------------------------------------------------
    */

    public function test_partner_can_open_own_client_card_but_not_foreign(): void
    {
        $partnerA = $this->makePartner();
        $partnerB = $this->makePartner();

        $ownClient = Client::factory()->forPartner($partnerA->id)->create();
        $foreignClient = Client::factory()->forPartner($partnerB->id)->create();

        $token = $this->loginAs(
            User::factory()->partner()->create(['partner_id' => $partnerA->id])
        );

        $this->withToken($token)
            ->getJson("/api/clients/{$ownClient->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $ownClient->id);

        $this->withToken($token)
            ->getJson("/api/clients/{$foreignClient->id}")
            ->assertStatus(403);
    }

    public function test_client_role_cannot_open_crm_card(): void
    {
        // ЛК клиента работает отдельно; в CRM карточка клиенту недоступна
        $client = Client::factory()->create();
        $token = $this->loginAs(
            User::factory()->create([
                'role' => Role::Client,
                'email' => $client->email,
            ])
        );

        $this->withToken($token)
            ->getJson("/api/clients/{$client->id}")
            ->assertStatus(403);
    }

    /*
    |--------------------------------------------------------------------------
    | Админ-панель (middleware role:admin)
    |--------------------------------------------------------------------------
    */

    public function test_admin_can_list_users(): void
    {
        User::factory()->count(3)->create();

        $token = $this->loginAs(User::factory()->admin()->create());

        $this->withToken($token)
            ->getJson('/api/admin/users')
            ->assertOk()
            ->assertJsonPath('data.0.role', 'client'); // созданы фабрикой
    }

    public function test_partner_cannot_access_admin_users(): void
    {
        $partner = $this->makePartner();
        $token = $this->loginAs(
            User::factory()->partner()->create(['partner_id' => $partner->id])
        );

        $this->withToken($token)->getJson('/api/admin/users')->assertStatus(403);
    }

    public function test_accountant_cannot_access_admin_users(): void
    {
        $token = $this->loginAs(User::factory()->accountant()->create());

        $this->withToken($token)->getJson('/api/admin/users')->assertStatus(403);
    }
}
