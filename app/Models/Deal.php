<?php

namespace App\Models;

use App\Enums\DealSource;
use App\Enums\DealStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Сделка — зафиксированная продажа партнёра клиенту
 * (сумма, категория, дата, источник), раздел 3 ТЗ.
 *
 * Сделки не удаляются: финансовая история меняется только статусом.
 */
class Deal extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'partner_id',
        'manager_id',
        'category_id',
        'amount',
        'deal_date',
        'source',
        'status',
        'comment',
        'qr_payload',
        'confirmed_at',
        'paid_at',
        'closed_at',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'deal_date' => 'date',
        'source' => DealSource::class,
        'status' => DealStatus::class,
        'confirmed_at' => 'datetime',
        'paid_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | Связи
    |--------------------------------------------------------------------------
    */

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    /**
     * Менеджер партнёра, создавший сделку.
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Расчёт комиссии по сделке (п. 5.3 ТЗ).
     */
    public function commissionCalculation(): HasOne
    {
        return $this->hasOne(CommissionCalculation::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Статусный автомат (п. 5.3 ТЗ)
    |--------------------------------------------------------------------------
    */

    /**
     * Допустим ли переход в новый статус.
     */
    public function canTransitionTo(DealStatus $status): bool
    {
        return in_array($status, $this->status->allowedTransitions(), true);
    }

    /**
     * Перевести сделку в статус (вызывается из сервиса на этапе 4).
     */
    public function transitionTo(DealStatus $status): bool
    {
        if (! $this->canTransitionTo($status)) {
            return false;
        }

        $this->status = $status;

        match ($status) {
            DealStatus::Confirmed => $this->confirmed_at = now(),
            DealStatus::Paid => $this->paid_at = now(),
            DealStatus::Closed => $this->closed_at = now(),
            default => null,
        };

        return $this->save();
    }
}
