<?php

namespace App\Enums;

/**
 * Статусы сделки (п. 5.3 ТЗ):
 * «новая → подтверждена → оплачена → закрыта/отменена».
 */
enum DealStatus: string
{
    case New = 'new';
    case Confirmed = 'confirmed';
    case Paid = 'paid';
    case Closed = 'closed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Новая',
            self::Confirmed => 'Подтверждена',
            self::Paid => 'Оплачена',
            self::Closed => 'Закрыта',
            self::Cancelled => 'Отменена',
        };
    }

    /**
     * Переходы статусов, разрешённые конечным автоматом.
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::New => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::Paid, self::Cancelled],
            self::Paid => [self::Closed],
            self::Closed, self::Cancelled => [],
        };
    }

    /**
     * Сделки в этом статусе участвуют в расчёте комиссий.
     */
    public function countsForCommission(): bool
    {
        return in_array($this, [self::Confirmed, self::Paid, self::Closed], true);
    }
}
