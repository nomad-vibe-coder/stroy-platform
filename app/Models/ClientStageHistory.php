<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * История смены этапа строительства клиента
 * (кто, когда и с какого этапа на какой перевёл).
 */
class ClientStageHistory extends Model
{
    protected $table = 'client_stage_history';

    public const UPDATED_AT = null;

    protected $fillable = [
        'client_id',
        'from_stage_id',
        'to_stage_id',
        'changed_by',
        'comment',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function fromStage(): BelongsTo
    {
        return $this->belongsTo(ConstructionStage::class, 'from_stage_id');
    }

    public function toStage(): BelongsTo
    {
        return $this->belongsTo(ConstructionStage::class, 'to_stage_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
