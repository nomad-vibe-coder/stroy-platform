<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Персональная акция/предложение для клиентов (п. 5.2 ТЗ).
 */
class Promotion extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'link',
        'target_stage_id',
        'starts_at',
        'ends_at',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    /**
     * Целевой этап строительства (null — для всех клиентов).
     */
    public function targetStage(): BelongsTo
    {
        return $this->belongsTo(ConstructionStage::class, 'target_stage_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Акция активна сейчас.
     */
    public function isActiveNow(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $now = now();

        if ($this->starts_at && $now->lt($this->starts_at)) {
            return false;
        }

        if ($this->ends_at && $now->gt($this->ends_at)) {
            return false;
        }

        return true;
    }
}
