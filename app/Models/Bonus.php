<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Движение бонусов клиента (ЛК клиента, п. 5.2 ТЗ).
 */
class Bonus extends Model
{
    use HasFactory;

    /**
     * Типы движений.
     */
    public const TYPE_ACCRUAL = 'accrual';      // начисление
    public const TYPE_SPEND = 'spend';          // списание
    public const TYPE_ADJUSTMENT = 'adjustment'; // корректировка

    protected $fillable = [
        'client_id',
        'deal_id',
        'type',
        'amount',
        'balance_after',
        'description',
        'created_by',
        'expires_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'balance_after' => 'decimal:2',
        'expires_at' => 'datetime',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
