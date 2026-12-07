<?php

namespace Tests\Unit;

use App\Enums\DealStatus;
use App\Enums\Role;
use PHPUnit\Framework\TestCase;

/**
 * Smoke-тесты доменных правил (без БД).
 */
class EnumsTest extends TestCase
{
    public function test_role_has_all_values_from_spec(): void
    {
        $this->assertSame(
            ['admin', 'partner', 'partner_manager', 'accountant', 'client'],
            array_map(fn (Role $role) => $role->value, Role::cases())
        );
    }

    public function test_role_labels_are_in_russian(): void
    {
        $this->assertSame('Администратор', Role::Admin->label());
        $this->assertSame('Партнёр', Role::Partner->label());
        $this->assertSame('Менеджер партнёра', Role::PartnerManager->label());
        $this->assertSame('Бухгалтер', Role::Accountant->label());
        $this->assertSame('Клиент', Role::Client->label());
    }

    public function test_crm_roles_exclude_accountant_and_client(): void
    {
        $crm = Role::crmRoles();

        $this->assertContains(Role::Admin, $crm);
        $this->assertContains(Role::Partner, $crm);
        $this->assertContains(Role::PartnerManager, $crm);
        $this->assertNotContains(Role::Accountant, $crm);
        $this->assertNotContains(Role::Client, $crm);
    }

    public function test_deal_status_flow_matches_spec(): void
    {
        // новая → подтверждена → оплачена → закрыта
        $this->assertContains(DealStatus::Confirmed, DealStatus::New->allowedTransitions());
        $this->assertContains(DealStatus::Paid, DealStatus::Confirmed->allowedTransitions());
        $this->assertContains(DealStatus::Closed, DealStatus::Paid->allowedTransitions());

        // отменена — терминальный статус
        $this->assertSame([], DealStatus::Cancelled->allowedTransitions());
        $this->assertSame([], DealStatus::Closed->allowedTransitions());
    }

    public function test_deal_statuses_that_count_for_commission(): void
    {
        $this->assertFalse(DealStatus::New->countsForCommission());
        $this->assertFalse(DealStatus::Cancelled->countsForCommission());
        $this->assertTrue(DealStatus::Confirmed->countsForCommission());
        $this->assertTrue(DealStatus::Paid->countsForCommission());
        $this->assertTrue(DealStatus::Closed->countsForCommission());
    }
}
