<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Начисление комиссии по сделке (п. 5.3 ТЗ).
 *
 * Одна сделка — одно начисление (deal_id уникален).
 */
class CommissionCalculation extends Model
{
    protected $table = 'commission_calculations';

    use HasFactory;

    protected $fillable = [
        'deal_id',
        'partner_id',
        'rule_id',
        'base_amount',
        'rate_percent',
        'commission_amount',
        'status',
        'payout_id',
        'calculated_at',
        'paid_at',
    ];

    protected $casts = [
        'base_amount' => 'decimal:2',
        'rate_percent' => 'decimal:2',
        'commission_amount' => 'decimal:2',
        'calculated_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(CommissionRule::class, 'rule_id');
    }

    public function payout(): BelongsTo
    {
        return $this->belongsTo(Payout::class);
    }
}
