<?php

namespace App\Models;

use App\Enums\DealSource;
use App\Enums\DealStatus;
use Illuminate\Database\Eloquent\Builder;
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

    /*
    |--------------------------------------------------------------------------
    | Область видимости и фильтры (п. 5.1 ТЗ)
    |--------------------------------------------------------------------------
    */

    /**
     * Сделки, видимые пользователю (матрица прав, раздел 4 ТЗ).
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match (true) {
            $user->isAdmin(), $user->isAccountant() => $query,
            $user->isPartner(), $user->isPartnerManager() => $query
                ->whereNotNull('partner_id')
                ->where('partner_id', $user->partner_id),
            $user->isClient() => $query->whereHas(
                'client',
                fn ($q) => $q->where('user_id', $user->id)
            ),
            default => $query->whereRaw('1 = 0'),
        };
    }

    /**
     * Фильтры списка сделок: статус, клиент, категория, период,
     * партнёр (админ), поиск (п. 5.1 ТЗ).
     *
     * @param  array<string, mixed>  $filters
     */
    public function scopeApplyFilters(Builder $query, array $filters, ?User $user = null): Builder
    {
        if (! empty($filters['status']) && is_string($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['client_id']) && is_numeric($filters['client_id'])) {
            $query->where('client_id', (int) $filters['client_id']);
        }

        if (! empty($filters['category_id']) && is_numeric($filters['category_id'])) {
            $query->where('category_id', (int) $filters['category_id']);
        }

        if (! empty($filters['partner_id']) && is_numeric($filters['partner_id'])
            && $user?->isAdmin()) {
            $query->where('partner_id', (int) $filters['partner_id']);
        }

        $from = $filters['date_from'] ?? null;
        if (is_string($from) && strtotime($from) !== false) {
            $query->whereDate('deal_date', '>=', date('Y-m-d', strtotime($from)));
        }

        $to = $filters['date_to'] ?? null;
        if (is_string($to) && strtotime($to) !== false) {
            $query->whereDate('deal_date', '<=', date('Y-m-d', strtotime($to)));
        }

        // Поиск: комментарий сделки или имя клиента
        if (is_string($filters['q'] ?? null) && trim($filters['q']) !== '') {
            $search = trim($filters['q']);
            $operator = $query->getQuery()->getConnection()->getDriverName() === 'pgsql'
                ? 'ilike'
                : 'like';

            $query->where(function ($q) use ($search, $operator) {
                $q->where('comment', $operator, "%{$search}%")
                    ->orWhereHas('client', fn ($cq) => $cq->where('name', $operator, "%{$search}%"));
            });
        }

        return $query;
    }
}
