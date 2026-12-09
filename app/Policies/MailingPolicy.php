<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Mailing;
use App\Models\User;

/**
 * Политика e-mail-рассылок (п. 5.1 → 5.5 ТЗ).
 *
 *  Ввод/рассылка: админ, партнёр, менеджер партнёра;
 *  Просмотр:      админ — все, автор — свои рассылки;
 *  Редактирование/удаление: запрещено (отправляется очередью).
 */
class MailingPolicy
{
    /**
     * Просмотр списка рассылок.
     */
    public function viewAny(User $user): bool
    {
        return $user->role->in(...Role::crmRoles());
    }

    /**
     * Просмотр рассылки: админ — все, автор — свои.
     */
    public function view(User $user, Mailing $mailing): bool
    {
        return $user->isAdmin() || $mailing->created_by === $user->id;
    }

    /**
     * Отправка рассылки.
     */
    public function create(User $user): bool
    {
        return $user->role->in(...Role::crmRoles());
    }

    /**
     * Редактирование запрещено: письма уходят через очередь.
     */
    public function update(User $user, Mailing $mailing): bool
    {
        return false;
    }

    /**
     * Удаление запрещено: история отправок сохраняется.
     */
    public function delete(User $user): bool
    {
        return false;
    }
}
