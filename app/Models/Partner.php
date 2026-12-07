<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Партнёрская компания — подрядчик/поставщик, продающий
 * товары/услуги клиентам проекта (раздел 3 ТЗ).
 */
class Partner extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'inn',
        'contact_name',
        'contact_email',
        'contact_phone',
        'website',
        'status',
        'commission_group',
        'notes',
    ];

    protected $casts = [
        'status' => 'string',
    ];

    /*
    |--------------------------------------------------------------------------
    | Связи
    |--------------------------------------------------------------------------
    */

    /**
     * Пользователи партнёра (роли partner и partner_manager).
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Клиенты, закреплённые за партнёром.
     */
    public function clients(): HasMany
    {
        return $this->hasMany(Client::class, 'assigned_partner_id');
    }

    /**
     * Сделки партнёра.
     */
    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class);
    }

    /**
     * Индивидуальные правила комиссий партнёра.
     */
    public function commissionRules(): HasMany
    {
        return $this->hasMany(CommissionRule::class);
    }

    /**
     * Выплаты партнёру.
     */
    public function payouts(): HasMany
    {
        return $this->hasMany(Payout::class);
    }

    /**
     * Начисления комиссий партнёра.
     */
    public function commissionCalculations(): HasMany
    {
        return $this->hasMany(CommissionCalculation::class);
    }

    /**
     * Активен ли партнёр.
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
