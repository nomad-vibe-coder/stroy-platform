<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Конечный покупатель, зарегистрированный в системе (раздел 3 ТЗ).
 *
 * Ведётся в CRM партнёром/администратором; этап строительства
 * для клиента доступен только на чтение (п. 5.2 ТЗ).
 */
class Client extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'name',
        'email',
        'phone',
        'stage_id',
        'source',
        'assigned_partner_id',
        'assigned_manager_id',
        'created_by',
        'notes',
        'last_purchase_at',
    ];

    protected $casts = [
        'last_purchase_at' => 'date',
    ];

    /*
    |--------------------------------------------------------------------------
    | Связи
    |--------------------------------------------------------------------------
    */

    /**
     * Учётная запись в ЛК клиента (если зарегистрирована).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Текущий этап строительства.
     */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(ConstructionStage::class, 'stage_id');
    }

    /**
     * Партнёр, за которым закреплён клиент.
     */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'assigned_partner_id');
    }

    /**
     * Менеджер партнёра, назначенный на клиента.
     */
    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_manager_id');
    }

    /**
     * Пользователь, создавший карточку клиента.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * История покупок (сделки).
     */
    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class);
    }

    /**
     * Задачи, привязанные к клиенту.
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * История смены этапов строительства.
     */
    public function stageHistory(): HasMany
    {
        return $this->hasMany(ClientStageHistory::class);
    }

    /**
     * Движения бонусов.
     */
    public function bonuses(): HasMany
    {
        return $this->hasMany(Bonus::class);
    }

    /**
     * Выданные QR-коды идентификации.
     */
    public function qrTokens(): HasMany
    {
        return $this->hasMany(QrToken::class);
    }

    /**
     * Сумма покупок (по подтверждённым сделкам).
     *
     * @return float
     */
    public function totalSpent(): float
    {
        return (float) $this->deals()
            ->whereIn('status', ['confirmed', 'paid', 'closed'])
            ->sum('amount');
    }
}
