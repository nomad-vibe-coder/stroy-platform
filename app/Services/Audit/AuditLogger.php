<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Аудит ключевых операций (п. 6.2 ТЗ): сделки, выплаты,
 * смена прав, входы, регистрация.
 *
 * Ошибка аудита не должна ломать основную операцию —
 * все исключения перехватываются и пишутся в лог приложения.
 */
class AuditLogger
{
    /**
     * Записать действие в журнал аудита.
     *
     * @param  string  $action  Код действия: auth.login, deal.created, user.role_changed...
     * @param  class-string<Model>|Model|null  $subject  Объект действия
     * @param  array<string, mixed>|null  $old  Состояние до изменения
     * @param  array<string, mixed>|null  $new  Состояние после изменения
     */
    public static function log(
        string $action,
        Model|string|null $subject = null,
        ?array $old = null,
        ?array $new = null
    ): void {
        try {
            if (is_string($subject)) {
                $subjectType = $subject;
                $subjectId = null;
            } elseif ($subject instanceof Model) {
                $subjectType = $subject::class;
                $subjectId = $subject->getKey();
            } else {
                $subjectType = null;
                $subjectId = null;
            }

            $user = Auth::user() ?? auth('api')->user();

            AuditLog::create([
                'user_id' => $user?->getAuthIdentifier(),
                'action' => $action,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'old_values' => $old,
                'new_values' => $new,
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Audit log failed', [
                'action' => $action,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
