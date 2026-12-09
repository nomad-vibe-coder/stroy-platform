<?php

namespace App\Models;

use App\Enums\TaskStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Задача/напоминание, привязанная к клиенту (п. 5.1 ТЗ).
 */
class Task extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'partner_id',
        'assigned_to',
        'created_by',
        'title',
        'description',
        'due_date',
        'status',
        'completed_at',
    ];

    protected $casts = [
        'due_date' => 'date',
        'status' => TaskStatus::class,
        'completed_at' => 'datetime',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Просрочена ли задача (срок вышел, не выполнена).
     */
    public function isOverdue(): bool
    {
        return $this->due_date !== null
            && $this->due_date->isPast()
            && ! in_array($this->status, [TaskStatus::Done, TaskStatus::Cancelled], true);
    }

    /*
    |--------------------------------------------------------------------------
    | Область видимости и фильтры (п. 5.1 ТЗ)
    |--------------------------------------------------------------------------
    */

    /**
     * Задачи, видимые пользователю (матрица прав, раздел 4 ТЗ).
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match (true) {
            $user->isAdmin() => $query,
            $user->isPartner() => $query->whereNotNull('partner_id')
                ->where('partner_id', $user->partner_id),
            $user->isPartnerManager() => $query->where(function ($q) use ($user) {
                $q->where('assigned_to', $user->id)
                    ->orWhere(function ($qq) use ($user) {
                        $qq->whereNotNull('partner_id')
                            ->where('partner_id', $user->partner_id);
                    });
            }),
            default => $query->whereRaw('1 = 0'),
        };
    }

    /**
     * Фильтры списка задач: статус, клиент, просроченные, срок.
     *
     * @param  array<string, mixed>  $filters
     */
    public function scopeApplyFilters(Builder $query, array $filters): Builder
    {
        if (! empty($filters['status']) && is_string($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['client_id']) && is_numeric($filters['client_id'])) {
            $query->where('client_id', (int) $filters['client_id']);
        }

        // Просроченные: срок истёк, задача не выполнена и не отменена
        if (! empty($filters['overdue'])) {
            $query->whereDate('due_date', '<', now()->toDateString())
                ->whereIn('status', [TaskStatus::Open->value, TaskStatus::InProgress->value]);
        }

        $dueBefore = $filters['due_before'] ?? null;
        if (is_string($dueBefore) && strtotime($dueBefore) !== false) {
            $query->whereDate('due_date', '<=', date('Y-m-d', strtotime($dueBefore)));
        }

        return $query;
    }
}
