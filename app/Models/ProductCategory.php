<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Категория товара/услуги — используется в сделках
 * и для ставок комиссий (п. 5.3 ТЗ).
 */
class ProductCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'description',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Сделки категории.
     */
    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class, 'category_id');
    }

    /**
     * Правила комиссий категории.
     */
    public function commissionRules(): HasMany
    {
        return $this->hasMany(CommissionRule::class, 'category_id');
    }
}
