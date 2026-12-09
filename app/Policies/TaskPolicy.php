<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Task;
use App\Models\User;

/**
 * Политика задач/напоминаний (матрица прав, раздел 4 ТЗ).
 *
 *  Ввод задач:   админ, партнёр, менеджер партнёра;
 *  Просмотр:     админ — все, партнёр — своей компании,
 *                менеджер — назначенные + компания;
 *  Статусы:      по своим задачам; удаление запрещено (отмена статусом).
 */
class TaskPolicy
{
    /**
     * Просмотр списка задач.
     */
    public function viewAny(User $user): bool
    {
        return $user->role->in(...Role::crmRoles());
    }

    /**
     * Просмотр задачи.
     */
    public function view(User $user, Task $task): bool
    {
        return match (true) {
            $user->isAdmin() => true,
            $user->isPartner() => $task->partner_id !== null
                && $task->partner_id === $user->partner_id,
            $user->isPartnerManager() => $task->assigned_to === $user->id
                || ($task->partner_id !== null && $task->partner_id === $user->partner_id),
            default => false,
        };
    }

    /**
     * Создание задачи/напоминания.
     */
    public function create(User $user): bool
    {
        return $user->role->in(...Role::crmRoles());
    }

    /**
     * Редактирование и смена статуса задачи.
     */
    public function update(User $user, Task $task): bool
    {
        return $this->view($user, $task);
    }

    /**
     * Удаление запрещено: задача отменяется статусом.
     */
    public function delete(User $user): bool
    {
        return false;
    }
}
