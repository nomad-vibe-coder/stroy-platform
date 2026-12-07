<?php

namespace App\Enums;

/**
 * Статусы задач и напоминаний (п. 5.1 ТЗ).
 */
enum TaskStatus: string
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case Done = 'done';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Открыта',
            self::InProgress => 'В работе',
            self::Done => 'Выполнена',
            self::Cancelled => 'Отменена',
        };
    }
}
