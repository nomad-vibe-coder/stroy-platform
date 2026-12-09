<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

/**
 * E-mail-рассылка клиентам (п. 5.1 → 5.5 ТЗ).
 *
 * Отправка выполняется очередью (SendMailingJob), статус
 * отражает фактическое состояние отправки.
 */
class Mailing extends Model
{
    use HasFactory;

    public const STATUS_QUEUED = 'queued';
    public const STATUS_SENDING = 'sending';
    public const STATUS_SENT = 'sent';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'created_by',
        'title',
        'subject',
        'body',
        'filter',
        'status',
        'total_recipients',
        'sent_count',
        'failed_count',
        'sent_at',
    ];

    protected $casts = [
        'filter' => 'array',
        'sent_at' => 'datetime',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Человекочитаемый статус.
     */
    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_QUEUED => 'В очереди',
            self::STATUS_SENDING => 'Отправляется',
            self::STATUS_SENT => 'Отправлена',
            self::STATUS_FAILED => 'Ошибка',
            default => $this->status,
        };
    }

    /**
     * Рассылки, доступные пользователю (админ — все, CRM — свои).
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->where('created_by', $user->id);
    }

    /**
     * Разрешённые фильтры получателей.
     *
     * @return array{scope: string, stage_id: int|null, source: string|null}
     */
    public function filterConfig(): array
    {
        return array_merge([
            'scope' => 'my',
            'stage_id' => null,
            'source' => null,
        ], $this->filter ?? []);
    }

    /**
     * Получатели рассылки: клиенты с email по фильтру
     * в границах видимости создателя.
     *
     * @return Collection<int, Client>
     */
    public function recipients(): Collection
    {
        $filter = $this->filterConfig();

        $query = Client::query()
            ->whereNotNull('email')
            ->where('email', '!=', '');

        if (($filter['stage_id'] ?? null) !== null) {
            $query->where('stage_id', $filter['stage_id']);
        }

        if (! empty($filter['source'])) {
            $query->where('source', $filter['source']);
        }

        // Scope: my — только клиенты создателя (его компания),
        // all — все клиенты (доступно админу).
        if ($filter['scope'] !== 'all' && $this->creator !== null) {
            $creator = $this->creator;

            if ($creator->isPartner()) {
                $query->whereNotNull('assigned_partner_id')
                    ->where('assigned_partner_id', $creator->partner_id);
            } elseif ($creator->isPartnerManager()) {
                $query->where('assigned_manager_id', $creator->id);
            } elseif (! $creator->isAdmin()) {
                $query->whereRaw('1 = 0');
            }
        }

        return $query->get();
    }
}
