<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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

    /*
    |--------------------------------------------------------------------------
    | Область видимости и фильтры (п. 5.1 ТЗ)
    |--------------------------------------------------------------------------
    */

    /**
     * Клиенты, видимые пользователю (матрица прав, раздел 4 ТЗ).
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match (true) {
            $user->isAdmin() => $query,
            $user->isPartner() => $query->whereNotNull('assigned_partner_id')
                ->where('assigned_partner_id', $user->partner_id),
            $user->isPartnerManager() => $query->whereNotNull('assigned_manager_id')
                ->where('assigned_manager_id', $user->id),
            default => $query->whereRaw('1 = 0'),
        };
    }

    /**
     * Фильтры списка клиентов: этап, дата последней покупки,
     * сумма покупок, источник, партнёр (админ), поиск (п. 5.1 ТЗ).
     *
     * @param  array<string, mixed>  $filters
     */
    public function scopeApplyFilters(Builder $query, array $filters, ?User $user = null): Builder
    {
        if (! empty($filters['stage_id']) && is_numeric($filters['stage_id'])) {
            $query->where('stage_id', (int) $filters['stage_id']);
        }

        if (! empty($filters['source']) && is_string($filters['source'])) {
            $query->where('source', $filters['source']);
        }

        // Фильтр по партнёру доступен только администратору
        if (! empty($filters['partner_id']) && is_numeric($filters['partner_id'])
            && $user?->isAdmin()) {
            $query->where('assigned_partner_id', (int) $filters['partner_id']);
        }

        // Дата последней покупки (кривая дата из query не должна ронять запрос)
        $since = $filters['purchased_since'] ?? null;
        if (is_string($since) && strtotime($since) !== false) {
            $query->whereDate('last_purchase_at', '>=', date('Y-m-d', strtotime($since)));
        }

        // Сумма покупок: клиенты с суммой сделок (подтверждённые,
        // оплаченные, закрытые) не меньше указанной
        $minAmount = $filters['min_amount'] ?? null;
        if (is_numeric($minAmount) && (float) $minAmount > 0) {
            $query->whereIn('id', function ($sub) use ($minAmount) {
                $sub->select('client_id')
                    ->from('deals')
                    ->whereIn('status', ['confirmed', 'paid', 'closed'])
                    ->groupBy('client_id')
                    // CAST: PDO на sqlite биндит float как текст, а SQLite
                    // сравнивает числовой SUM с TEXT как «меньше» (всегда false)
                    ->havingRaw('SUM(amount) >= CAST(? AS REAL)', [(float) $minAmount]);
            });
        }

        // Поиск: имя, телефон, email (п. 5.1 ТЗ)
        if (is_string($filters['q'] ?? null) && trim($filters['q']) !== '') {
            $search = trim($filters['q']);

            // ilike — регистронезависимый поиск в PostgreSQL;
            // в тестах (sqlite) используется LIKE
            $operator = $query->getQuery()->getConnection()->getDriverName() === 'pgsql'
                ? 'ilike'
                : 'like';

            $query->where(function ($q) use ($search, $operator) {
                $q->where('name', $operator, "%{$search}%")
                    ->orWhere('phone', $operator, "%{$search}%")
                    ->orWhere('email', $operator, "%{$search}%");
            });
        }

        return $query;
    }
}
