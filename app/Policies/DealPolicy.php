<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Deal;
use App\Models\User;

/**
 * Политика сделок (матрица прав, раздел 4 ТЗ).
 *
 *  Ввод сделок:     админ, партнёр, менеджер партнёра;
 *  Просмотр:        админ — все, партнёр/менеджер — свои,
 *                   бухгалтер — все (финансовые отчёты),
 *                   клиент — только свои (история покупок ЛК);
 *  Статусы/правки:  админ, партнёр/менеджер — по своим сделкам;
 *  Удаление:        запрещено (сделка отменяется статусом).
 */
class DealPolicy
{
    /**
     * Просмотр списка сделок.
     */
    public function viewAny(User $user): bool
    {
        return $user->role->in(...[...Role::crmRoles(), Role::Accountant]);
    }

    /**
     * Просмотр сделки.
     */
    public function view(User $user, Deal $deal): bool
    {
        return match (true) {
            $user->isAdmin() => true,
            $user->isAccountant() => true,
            $user->isPartner() => $deal->partner_id === $user->partner_id,
            $user->isPartnerManager() => $deal->partner_id === $user->partner_id,
            $user->isClient() => $deal->client?->user_id === $user->id,
            default => false,
        };
    }

    /**
     * Ввод сделки (вручную / QR / импорт).
     */
    public function create(User $user): bool
    {
        return $user->role->in(...Role::crmRoles());
    }

    /**
     * Редактирование сделки и смена статусов.
     *
     * Бухгалтер — только чтение (выплаты ведутся отдельным
     * модулем на этапе 4).
     */
    public function update(User $user, Deal $deal): bool
    {
        return match (true) {
            $user->isAdmin() => true,
            $user->isPartner(), $user->isPartnerManager() => $deal->partner_id === $user->partner_id,
            default => false,
        };
    }

    /**
     * Удаление запрещено: финансовая история меняется только статусом
     * («отменена»), п. 5.3 ТЗ.
     */
    public function delete(User $user): bool
    {
        return false;
    }
}
