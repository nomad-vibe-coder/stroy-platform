<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Краткоживущий QR-токен идентификации клиента (п. 5.2 ТЗ).
 *
 * Содержит ID клиента + криптографическую подпись (HMAC).
 * TTL настраивается (по умолчанию 5 минут), токен можно обновить;
 * одноразовость фиксируется через used_at при создании сделки.
 */
class QrToken extends Model
{
    use HasFactory;

    /**
     * TTL по умолчанию, секунд (5 минут).
     */
    public const DEFAULT_TTL = 300;

    protected $fillable = [
        'client_id',
        'token',
        'signature',
        'expires_at',
        'used_at',
        'used_deal_id',
        'created_ip',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'used_at' => 'datetime',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function usedDeal(): BelongsTo
    {
        return $this->belongsTo(Deal::class, 'used_deal_id');
    }

    /**
     * Токен действителен (не истёк и не использован).
     */
    public function isValid(): bool
    {
        return $this->used_at === null
            && $this->expires_at !== null
            && $this->expires_at->isFuture();
    }

    /**
     * Создать новый токен для клиента с заданным TTL.
     *
     * @param  int  $ttlSeconds  TTL в секундах (по умолчанию 5 минут)
     */
    public static function issueFor(Client $client, int $ttlSeconds = self::DEFAULT_TTL): self
    {
        $token = Str::random(64);

        return static::create([
            'client_id' => $client->id,
            'token' => $token,
            // Подпись: HMAC-SHA256 от "id:token" с секретом приложения
            'signature' => hash_hmac('sha256', $client->id.':'.$token, (string) config('app.key')),
            'expires_at' => now()->addSeconds($ttlSeconds),
            'created_ip' => request()?->ip(),
        ]);
    }

    /**
     * Проверить подпись токена.
     */
    public function verifySignature(): bool
    {
        $expected = hash_hmac('sha256', $this->client_id.':'.$this->token, (string) config('app.key'));

        return hash_equals($expected, (string) $this->signature);
    }
}
