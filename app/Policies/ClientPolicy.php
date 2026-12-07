<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Client;
use App\Models\User;

/**
 * Политика клиентов CRM (матрица прав, раздел 4 ТЗ).
 *
 *  Админ          — все клиенты;
 *  Партнёр        — только свои (assigned_partner_id = partner_id);
 *  Менеджер       — только назначенные (assigned_manager_id = user.id);
 *  Бухгалтер      — доступ закрыт (— в матрице);
 *  Клиент         — доступ закрыт (свой ЛК работает отдельно).
 */
class ClientPolicy
{
    /**
     * Просмотр списка клиентов.
     */
    public function viewAny(User $user): bool
    {
        return $user->role->in(...Role::crmRoles());
    }

    /**
     * Просмотр карточки клиента.
     */
    public function view(User $user, Client $client): bool
    {
        return match (true) {
            $user->isAdmin() => true,
            $user->isPartner() => $client->assigned_partner_id !== null
                && $client->assigned_partner_id === $user->partner_id,
            $user->isPartnerManager() => $client->assigned_manager_id === $user->id,
            default => false,
        };
    }

    /**
     * Создание карточки клиента.
     */
    public function create(User $user): bool
    {
        return $user->role->in(...Role::crmRoles());
    }

    /**
     * Редактирование карточки клиента.
     */
    public function update(User $user, Client $client): bool
    {
        return $this->view($user, $client);
    }

    /**
     * Смена этапа строительства (ведёт партнёр/админ, п. 5.2 ТЗ).
     */
    public function changeStage(User $user, Client $client): bool
    {
        return $this->view($user, $client);
    }

    /**
     * Удаление карточки — только администратор.
     */
    public function delete(User $user): bool
    {
        return $user->isAdmin();
    }
}
