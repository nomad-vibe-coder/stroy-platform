<?php

namespace Database\Seeders;

use App\Enums\DealSource;
use App\Enums\DealStatus;
use App\Enums\Role;
use App\Models\Client;
use App\Models\CommissionRule;
use App\Models\ConstructionStage;
use App\Models\Deal;
use App\Models\Partner;
use App\Models\ProductCategory;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Демонстрационные данные Этапа 1: вход по ролям + схема БД.
 *
 * Все учётные записи — пароль "password" (см. README).
 */
class DatabaseSeeder extends Seeder
{
    /**
     * Заполнение базы данных.
     */
    public function run(): void
    {
        // --- Этапы строительства (п. 3 ТЗ) ---
        $stages = [
            ['name' => 'Фундамент', 'code' => 'foundation', 'sort_order' => 1],
            ['name' => 'Стены', 'code' => 'walls', 'sort_order' => 2],
            ['name' => 'Кровля', 'code' => 'roofing', 'sort_order' => 3],
            ['name' => 'Отделка', 'code' => 'finishing', 'sort_order' => 4],
        ];

        foreach ($stages as $stage) {
            ConstructionStage::firstOrCreate(['code' => $stage['code']], $stage);
        }

        $stageWalls = ConstructionStage::where('code', 'walls')->first();

        // --- Категории товаров/услуг (п. 5.3 ТЗ) ---
        $categories = [
            ['name' => 'Материалы', 'code' => 'materials', 'sort_order' => 1],
            ['name' => 'Работы', 'code' => 'works', 'sort_order' => 2],
            ['name' => 'Оборудование', 'code' => 'equipment', 'sort_order' => 3],
            ['name' => 'Проектная документация', 'code' => 'project_docs', 'sort_order' => 4],
        ];

        foreach ($categories as $category) {
            ProductCategory::firstOrCreate(['code' => $category['code']], $category);
        }

        $categoryWorks = ProductCategory::where('code', 'works')->first();

        // --- Партнёрская компания ---
        $partner = Partner::firstOrCreate(
            ['slug' => 'strojdom'],
            [
                'name' => 'ООО «СтройДом»',
                'inn' => '7701234567',
                'contact_name' => 'Иванов Иван Иванович',
                'contact_email' => 'partner@platform.local',
                'contact_phone' => '+7 (495) 123-45-67',
                'status' => 'active',
                'commission_group' => 'basic',
                'notes' => 'Демонстрационный партнёр (Этап 1).',
            ]
        );

        // --- Пользователи всех ролей (матрица прав, раздел 4 ТЗ) ---
        // Пользователи всех ролей (пароль везде "password")
        $password = Hash::make('password');

        $admin = User::firstOrCreate(
            ['email' => 'admin@platform.local'],
            [
                'name' => 'Администратор',
                'password' => $password,
                'role' => Role::Admin,
                'is_active' => true,
            ]
        );

        $partnerUser = User::firstOrCreate(
            ['email' => 'partner@platform.local'],
            [
                'name' => 'Партнёр СтройДом',
                'password' => $password,
                'role' => Role::Partner,
                'partner_id' => $partner->id,
                'is_active' => true,
            ]
        );

        $managerUser = User::firstOrCreate(
            ['email' => 'manager@platform.local'],
            [
                'name' => 'Менеджер СтройДом',
                'password' => $password,
                'role' => Role::PartnerManager,
                'partner_id' => $partner->id,
                'is_active' => true,
            ]
        );

        User::firstOrCreate(
            ['email' => 'accountant@platform.local'],
            [
                'name' => 'Бухгалтер',
                'password' => $password,
                'role' => Role::Accountant,
                'is_active' => true,
            ]
        );

        $clientUser = User::firstOrCreate(
            ['email' => 'client@platform.local'],
            [
                'name' => 'Пётр Петров',
                'password' => $password,
                'role' => Role::Client,
                'phone' => '+79161234567',
                'is_active' => true,
            ]
        );

        // --- Карточка клиента в CRM ---
        $client = Client::firstOrCreate(
            ['user_id' => $clientUser->id],
            [
                'name' => $clientUser->name,
                'email' => $clientUser->email,
                'phone' => $clientUser->phone,
                'stage_id' => $stageWalls?->id,
                'source' => 'website',
                'assigned_partner_id' => $partner->id,
                'assigned_manager_id' => $managerUser->id,
                'created_by' => $admin->id,
                'last_purchase_at' => now()->subDays(10)->toDateString(),
                'notes' => 'Демонстрационный клиент: дом 120 м², этап «Стены».',
            ]
        );

        // --- Сделка (статус «новая», источник «ручной ввод») ---
        Deal::firstOrCreate(
            [
                'client_id' => $client->id,
                'amount' => 150000,
            ],
            [
                'partner_id' => $partner->id,
                'manager_id' => $managerUser->id,
                'category_id' => $categoryWorks?->id,
                'deal_date' => now()->subDays(10)->toDateString(),
                'source' => DealSource::Manual,
                'status' => DealStatus::New,
                'comment' => 'Демонстрационная сделка: возведение стен.',
                'created_by' => $managerUser->id,
            ]
        );

        // --- Глобальное правило комиссии: 5% (п. 5.3 ТЗ) ---
        CommissionRule::firstOrCreate(
            [
                'partner_id' => null,
                'partner_group' => null,
                'category_id' => null,
                'min_amount' => 0,
                'max_amount' => null,
            ],
            [
                'rate_percent' => 5,
                'priority' => 100,
                'is_active' => true,
                'description' => 'Глобальная ставка 5% для всех партнёров и категорий.',
            ]
        );

        // --- Задача-напоминание (п. 5.1 ТЗ) ---
        Task::firstOrCreate(
            [
                'client_id' => $client->id,
                'title' => 'Согласовать смету на кровельные работы',
            ],
            [
                'partner_id' => $partner->id,
                'assigned_to' => $managerUser->id,
                'created_by' => $managerUser->id,
                'due_date' => now()->addDays(3)->toDateString(),
                'status' => 'open',
            ]
        );
    }
}
