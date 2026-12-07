<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Правило расчёта комиссии (п. 5.3 ТЗ).
 *
 * Поддерживает:
 *  - фиксированный процент (одна строка с min_amount = 0);
 *  - прогрессивную шкалу (несколько строк по диапазонам суммы);
 *  - разные ставки по категориям (category_id);
 *  - индивидуальные правила для партнёра (partner_id)
 *    или группы партнёров (partner_group).
 *
 * Приоритет: индивидуальное правило партнёра → группа → глобальное;
 * затем более узкий диапазон суммы и категория.
 */
class CommissionRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'partner_id',
        'partner_group',
        'category_id',
        'min_amount',
        'max_amount',
        'rate_percent',
        'priority',
        'is_active',
        'valid_from',
        'valid_to',
        'description',
    ];

    protected $casts = [
        'min_amount' => 'decimal:2',
        'max_amount' => 'decimal:2',
        'rate_percent' => 'decimal:2',
        'priority' => 'integer',
        'is_active' => 'boolean',
        'valid_from' => 'date',
        'valid_to' => 'date',
    ];

    /**
     * Партнёр (null — глобальное правило).
     */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    /**
     * Категория товаров/услуг (null — все категории).
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    /**
     * Правило действует на указанную дату сделки.
     */
    public function isActiveOn(string $date): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->valid_from && $date < $this->valid_from->toDateString()) {
            return false;
        }

        if ($this->valid_to && $date > $this->valid_to->toDateString()) {
            return false;
        }

        return true;
    }

    /**
     * Сумма сделки попадает в диапазон правила.
     */
    public function matchesAmount(float $amount): bool
    {
        if ($amount < (float) $this->min_amount) {
            return false;
        }

        if ($this->max_amount !== null && $amount > (float) $this->max_amount) {
            return false;
        }

        return true;
    }
}
