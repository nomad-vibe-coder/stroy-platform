<?php

namespace Tests\Feature;

use App\Enums\DealStatus;
use App\Enums\Role;
use App\Jobs\SendMailingJob;
use App\Models\Client;
use App\Models\ConstructionStage;
use App\Models\Deal;
use App\Models\Partner;
use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Тесты Этапа 2: CRM-модуль (п. 5.1–5.5, 6.1 ТЗ) —
 * клиенты и фильтры, сделки и конечный автомат статусов,
 * задачи, канбан, дашборд, рассылки, веб-вход.
 */
class Stage2Test extends TestCase
{
    use RefreshDatabase;

    /*
    |--------------------------------------------------------------------------
    | Вспомогательные методы
    |--------------------------------------------------------------------------
    */

    /**
     * Партнёр со своей компанией.
     */
    private function makePartner(): User
    {
        $company = Partner::create([
            'name' => 'СтройМир',
            'slug' => 'stroymir-'.uniqid(),
        ]);

        return User::factory()->partner()->create([
            'partner_id' => $company->id,
        ]);
    }

    /**
     * Клиент, назначенный партнёру.
     */
    private function makeClient(User $partner, array $attributes = []): Client
    {
        return Client::create(array_merge([
            'name' => 'Иванов Иван',
            'email' => 'client-'.uniqid().'@test.local',
            'phone' => '+79001234567',
            'source' => 'website',
            'assigned_partner_id' => $partner->partner_id,
            'created_by' => $partner->id,
        ], $attributes));
    }

    /**
     * Этап строительства.
     */
    private function makeStage(): ConstructionStage
    {
        return ConstructionStage::firstOrCreate(['code' => 'foundation'], [
            'name' => 'Фундамент',
            'sort_order' => 1,
        ]);
    }

    /**
     * Категория товара.
     */
    private function makeCategory(): ProductCategory
    {
        return ProductCategory::firstOrCreate(['code' => 'foundation'], [
            'name' => 'Фундамент',
            'sort_order' => 1,
        ]);
    }

    /**
     * JWT-токен пользователя (демо-пароль фабрики).
     */
    private function tokenFor(User $user): string
    {
        return $this->postJson('/api/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->json('token');
    }

    /**
     * Заголовок авторизации для API-запросов.
     *
     * @return array<string, string>
     */
    private function authHeader(User $user): array
    {
        return ['Authorization' => 'Bearer '.$this->tokenFor($user)];
    }

    /**
     * Сделка, созданная напрямую в БД (в обход HTTP).
     */
    private function makeDeal(User $partner, Client $client, array $attributes = []): Deal
    {
        return Deal::forceCreate(array_merge([
            'client_id' => $client->id,
            'partner_id' => $partner->partner_id,
            'amount' => 50000,
            'category_id' => $this->makeCategory()->id,
            'deal_date' => now()->toDateString(),
            'source' => 'manual',
            'status' => DealStatus::Confirmed,
            'created_by' => $partner->id,
        ], $attributes));
    }

    /*
    |--------------------------------------------------------------------------
    | Веб-аутентификация и маршруты (п. 6.1 ТЗ)
    |--------------------------------------------------------------------------
    */

    public function test_web_login_page_renders(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));
    }

    public function test_web_login_opens_dashboard_by_session(): void
    {
        $user = User::factory()->admin()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Dashboard'));
    }

    public function test_web_logout_closes_session(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/');

        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_accountant_cannot_open_clients_page(): void
    {
        $accountant = User::factory()->accountant()->create();

        $this->actingAs($accountant)->get('/clients')->assertForbidden();
    }

    public function test_accountant_gets_restricted_dashboard(): void
    {
        $accountant = User::factory()->accountant()->create();

        $this->actingAs($accountant)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard')
                ->where('restricted', true)
                ->where('metrics', null));
    }

    public function test_web_client_card_renders_for_partner(): void
    {
        $partner = $this->makePartner();
        $client = $this->makeClient($partner);

        $this->actingAs($partner)
            ->get("/clients/{$client->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Clients/Show')
                ->where('client.id', $client->id));
    }

    /*
    |--------------------------------------------------------------------------
    | Клиенты: фильтры и поиск (п. 5.1 ТЗ)
    |--------------------------------------------------------------------------
    */

    public function test_clients_filter_by_source_search_and_min_amount(): void
    {
        $partner = $this->makePartner();
        $big = $this->makeClient($partner, ['name' => 'Большой заказчик', 'source' => 'qr']);
        $small = $this->makeClient($partner, ['name' => 'Мелкий клиент', 'source' => 'website']);

        $this->makeDeal($partner, $big, ['amount' => 500000]);

        $auth = $this->authHeader($partner);

        // Источник
        $this->withHeaders($auth)->getJson('/api/clients?source=qr')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $big->id);

        // Поиск по имени
        $this->withHeaders($auth)->getJson('/api/clients?q=' . urlencode('Мелкий'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $small->id);

        // Сумма покупок (только подтверждённые/оплаченные/закрытые сделки)
        $this->withHeaders($auth)->getJson('/api/clients?min_amount=100000')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $big->id);
    }

    /*
    |--------------------------------------------------------------------------
    | Сделки: ввод и конечный автомат статусов (п. 5.1 → 5.3 ТЗ)
    |--------------------------------------------------------------------------
    */

    public function test_partner_creates_deal_and_walks_status_flow(): void
    {
        $partner = $this->makePartner();
        $client = $this->makeClient($partner);
        $category = $this->makeCategory();
        $auth = $this->authHeader($partner);

        // Ввод сделки вручную
        $create = $this->withHeaders($auth)->postJson('/api/deals', [
            'client_id' => $client->id,
            'amount' => 150000,
            'category_id' => $category->id,
            'deal_date' => now()->toDateString(),
            'source' => 'manual',
            'comment' => 'Тестовая сделка',
        ]);

        $create->assertCreated()->assertJsonPath('data.status', 'new');
        $dealId = $create->json('data.id');

        // Недопустимый переход «новая → оплачена»
        $this->withHeaders($auth)
            ->patchJson("/api/deals/{$dealId}/status", ['status' => 'paid'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');

        // Разрешённая цепочка: новая → подтверждена → оплачена → закрыта
        $this->withHeaders($auth)
            ->patchJson("/api/deals/{$dealId}/status", ['status' => 'confirmed'])
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed');

        $this->withHeaders($auth)
            ->patchJson("/api/deals/{$dealId}/status", ['status' => 'paid'])
            ->assertOk()
            ->assertJsonPath('data.status', 'paid');

        $this->withHeaders($auth)
            ->patchJson("/api/deals/{$dealId}/status", ['status' => 'closed'])
            ->assertOk()
            ->assertJsonPath('data.status', 'closed');
    }

    public function test_partner_sees_only_own_deals(): void
    {
        $partner = $this->makePartner();
        $own = $this->makeClient($partner, ['name' => 'Свой клиент']);

        $other = $this->makePartner();
        $foreignClient = $this->makeClient($other, ['name' => 'Чужой клиент']);
        $this->makeDeal($other, $foreignClient);

        $auth = $this->authHeader($partner);

        // У партнёра нет сделок
        $this->withHeaders($auth)->getJson('/api/deals')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // Создал свою — видит только её
        $this->withHeaders($auth)->postJson('/api/deals', [
            'client_id' => $own->id,
            'amount' => 10000,
            'category_id' => $this->makeCategory()->id,
            'deal_date' => now()->toDateString(),
            'source' => 'manual',
        ])->assertCreated();

        $this->withHeaders($auth)->getJson('/api/deals')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.client.id', $own->id);
    }

    /*
    |--------------------------------------------------------------------------
    | Задачи и напоминания (п. 5.1 ТЗ)
    |--------------------------------------------------------------------------
    */

    public function test_overdue_tasks_filter_and_done_sets_completed_at(): void
    {
        $partner = $this->makePartner();
        $client = $this->makeClient($partner);
        $auth = $this->authHeader($partner);

        // Просроченная задача
        $this->withHeaders($auth)->postJson('/api/tasks', [
            'client_id' => $client->id,
            'title' => 'Позвонить клиенту',
            'due_date' => now()->subDay()->toDateString(),
        ])->assertCreated()->assertJsonPath('data.status', 'open');

        // Фильтр «просроченные»
        $overdue = $this->withHeaders($auth)->getJson('/api/tasks?overdue=1');
        $overdue->assertOk()->assertJsonCount(1, 'data');
        $taskId = $overdue->json('data.0.id');
        $overdue->assertJsonPath('data.0.is_overdue', true);

        // Выполнение фиксирует completed_at
        $this->withHeaders($auth)
            ->patchJson("/api/tasks/{$taskId}/status", ['status' => 'done'])
            ->assertOk()
            ->assertJsonPath('data.status', 'done')
            ->assertJsonPath('data.completed_at', fn ($value) => $value !== null);

        // Просроченных больше нет (задача выполнена)
        $this->withHeaders($auth)->getJson('/api/tasks?overdue=1')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    /*
    |--------------------------------------------------------------------------
    | Канбан и смена этапа (п. 2, 5.1 ТЗ)
    |--------------------------------------------------------------------------
    */

    public function test_kanban_board_moves_client_and_records_history(): void
    {
        $partner = $this->makePartner();
        $client = $this->makeClient($partner);
        $stage = $this->makeStage();
        $auth = $this->authHeader($partner);

        // Доска: клиент без этапа попадает в «unstaged»
        $board = $this->withHeaders($auth)->getJson('/api/kanban');
        $board->assertOk()
            ->assertJsonStructure([
                'stages' => [['stage' => ['id', 'name'], 'clients']],
                'unstaged',
            ])
            ->assertJsonCount(1, 'unstaged');

        // Перенос на этап (доска → PATCH stage)
        $this->withHeaders($auth)
            ->patchJson("/api/clients/{$client->id}/stage", ['stage_id' => $stage->id])
            ->assertOk()
            ->assertJsonPath('data.stage.id', $stage->id);

        // История зафиксирована
        $this->assertDatabaseHas('client_stage_history', [
            'client_id' => $client->id,
            'from_stage_id' => null,
            'to_stage_id' => $stage->id,
            'changed_by' => $partner->id,
        ]);

        // Теперь клиент в колонке этапа
        $this->withHeaders($auth)->getJson('/api/kanban')
            ->assertOk()
            ->assertJsonCount(1, 'stages.0.clients')
            ->assertJsonCount(0, 'unstaged');
    }

    public function test_web_stage_change_records_history(): void
    {
        $partner = $this->makePartner();
        $client = $this->makeClient($partner);
        $stage = $this->makeStage();

        $this->actingAs($partner)
            ->patch("/clients/{$client->id}/stage", ['stage_id' => $stage->id])
            ->assertRedirect();

        $this->assertDatabaseHas('client_stage_history', [
            'client_id' => $client->id,
            'to_stage_id' => $stage->id,
            'changed_by' => $partner->id,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Дашборд партнёра (п. 5.1 ТЗ)
    |--------------------------------------------------------------------------
    */

    public function test_dashboard_returns_metrics_for_partner(): void
    {
        $partner = $this->makePartner();
        $client = $this->makeClient($partner);
        $this->makeDeal($partner, $client, ['amount' => 77000]);

        $this->withHeaders($this->authHeader($partner))
            ->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonStructure([
                'period_days',
                'clients' => ['total', 'new'],
                'deals' => ['period_count', 'period_sum', 'total_sum', 'by_status'],
                'tasks' => ['open', 'overdue'],
                'accruals' => ['count', 'sum'],
            ])
            ->assertJsonPath('clients.total', 1)
            ->assertJsonPath('deals.period_count', 1);
    }

    public function test_client_role_cannot_use_crm_endpoints(): void
    {
        $clientUser = User::factory()->create(); // роль по умолчанию — client
        $auth = $this->authHeader($clientUser);

        $this->withHeaders($auth)->getJson('/api/dashboard')->assertForbidden();
        $this->withHeaders($auth)->getJson('/api/clients')->assertForbidden();
        $this->withHeaders($auth)->getJson('/api/kanban')->assertForbidden();
    }

    /*
    |--------------------------------------------------------------------------
    | E-mail-рассылки через очередь (п. 5.1 → 5.5 ТЗ)
    |--------------------------------------------------------------------------
    */

    public function test_mailing_is_queued_and_scoped_to_author(): void
    {
        Queue::fake();

        $partner = $this->makePartner();
        $this->makeClient($partner);
        $auth = $this->authHeader($partner);

        // Создание ставит задачу в очередь
        $this->withHeaders($auth)->postJson('/api/mailings', [
            'title' => 'Акция на фундамент',
            'subject' => 'Скидка 10%',
            'body' => 'Здравствуйте! Рассказываем об акции.',
            'scope' => 'my',
        ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'queued');

        Queue::assertPushed(SendMailingJob::class, 1);

        // Рассылка всем клиентам — только администратору
        $this->withHeaders($auth)->postJson('/api/mailings', [
            'title' => 'Всем',
            'subject' => 'Тема',
            'body' => 'Текст',
            'scope' => 'all',
        ])->assertStatus(422);

        // Список: автор видит свою рассылку
        $this->withHeaders($auth)->getJson('/api/mailings')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        // Чужая рассылка другому партнёру не видна
        $other = $this->makePartner();
        $this->withHeaders($this->authHeader($other))->getJson('/api/mailings')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_accountant_cannot_open_mailings(): void
    {
        $accountant = User::factory()->accountant()->create();

        $this->withHeaders($this->authHeader($accountant))
            ->getJson('/api/mailings')
            ->assertForbidden();
    }
}
