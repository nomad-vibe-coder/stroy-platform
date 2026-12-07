<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Выплата партнёру (реестр выплат, п. 5.3 ТЗ).
 */
class Payout extends Model
{
    use HasFactory;

    protected $fillable = [
        'partner_id',
        'amount',
        'period_from',
        'period_to',
        'status',
        'document_number',
        'comment',
        'paid_at',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'period_from' => 'date',
        'period_to' => 'date',
        'paid_at' => 'datetime',
    ];

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Начисления, вошедшие в выплату.
     */
    public function calculations(): HasMany
    {
        return $this->hasMany(CommissionCalculation::class, 'payout_id');
    }
}
