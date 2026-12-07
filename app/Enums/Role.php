<?php

namespace App\Enums;

/**
 * Роли пользователей платформы (раздел 4 ТЗ).
 */
enum Role: string
{
    case Admin = 'admin';
    case Partner = 'partner';
    case PartnerManager = 'partner_manager';
    case Accountant = 'accountant';
    case Client = 'client';

    /**
     * Человекочитаемое название роли.
     */
    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Администратор',
            self::Partner => 'Партнёр',
            self::PartnerManager => 'Менеджер партнёра',
            self::Accountant => 'Бухгалтер',
            self::Client => 'Клиент',
        };
    }

    /**
     * Пользователь входит в одну из указанных ролей.
     */
    public function in(self ...$roles): bool
    {
        return in_array($this, $roles, true);
    }

    /**
     * Роли, которым разрешён доступ к CRM (ввод сделок и работа с клиентами).
     *
     * @return array<int, self>
     */
    public static function crmRoles(): array
    {
        return [self::Admin, self::Partner, self::PartnerManager];
    }

    /**
     * Роли, которым разрешён доступ к финансовым данным.
     *
     * @return array<int, self>
     */
    public static function financeRoles(): array
    {
        return [self::Admin, self::Partner, self::Accountant];
    }
}
