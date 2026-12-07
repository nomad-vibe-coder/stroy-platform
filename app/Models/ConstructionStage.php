<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Стадия жизненного цикла клиента
 * (фундамент → стены → кровля → отделка), раздел 3 ТЗ.
 */
class ConstructionStage extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'sort_order',
        'description',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    /**
     * Клиенты на этом этапе.
     */
    public function clients(): HasMany
    {
        return $this->hasMany(Client::class, 'stage_id');
    }

    /**
     * Этапы в порядке сортировки.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, self>
     */
    public static function ordered()
    {
        return static::orderBy('sort_order')->get();
    }
}
