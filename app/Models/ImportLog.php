<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Журнал импорта CSV с логом ошибок строк (п. 5.4 ТЗ).
 */
class ImportLog extends Model
{
    protected $table = 'import_logs';

    protected $fillable = [
        'user_id',
        'entity',
        'file_name',
        'status',
        'total_rows',
        'imported_rows',
        'failed_rows',
        'errors',
    ];

    protected $casts = [
        'total_rows' => 'integer',
        'imported_rows' => 'integer',
        'failed_rows' => 'integer',
        'errors' => 'array',
    ];

    /**
     * Статусы обработки файла импорта.
     */
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';

    /**
     * Пользователь, запустивший импорт.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
