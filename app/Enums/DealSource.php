<?php

namespace App\Enums;

/**
 * Источник сделки (п. 5.1 ТЗ): QR / ручной ввод / импорт.
 */
enum DealSource: string
{
    case Qr = 'qr';
    case Manual = 'manual';
    case Import = 'import';

    public function label(): string
    {
        return match ($this) {
            self::Qr => 'QR-идентификация',
            self::Manual => 'Ручной ввод',
            self::Import => 'Импорт CSV',
        };
    }
}
