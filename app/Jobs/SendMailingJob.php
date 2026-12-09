<?php

namespace App\Jobs;

use App\Mail\MailingMessage;
use App\Models\Mailing;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

/**
 * Отправка e-mail-рассылки одним заданием очереди (п. 5.1 → 5.5 ТЗ).
 *
 * Статусы: queued → sending → sent | failed.
 * Ошибки отдельных писем не прерывают рассылку — учитываются
 * в failed_count.
 */
class SendMailingJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Одна попытка: повторная рассылка отправила бы письма дублями.
     */
    public int $tries = 1;

    /**
     * Таймаут задачи (секунды).
     */
    public int $timeout = 300;

    /**
     * Создать новое задание.
     */
    public function __construct(public int $mailingId)
    {
    }

    /**
     * Выполнить отправку.
     */
    public function handle(): void
    {
        $mailing = Mailing::find($this->mailingId);

        // Повторный запуск или уже отправленная рассылка — выходим
        if (! $mailing || $mailing->status !== Mailing::STATUS_QUEUED) {
            return;
        }

        $mailing->update(['status' => Mailing::STATUS_SENDING]);

        try {
            $recipients = $mailing->recipients();

            $mailing->update(['total_recipients' => $recipients->count()]);

            $sent = 0;
            $failed = 0;

            foreach ($recipients as $client) {
                try {
                    Mail::to($client->email)->send(new MailingMessage($mailing, $client));
                    $sent++;
                } catch (\Throwable $e) {
                    report($e);
                    $failed++;
                }

                // Промежуточный прогресс — виден в интерфейсе
                if (($sent + $failed) % 20 === 0) {
                    $mailing->update(['sent_count' => $sent, 'failed_count' => $failed]);
                }
            }

            $mailing->update([
                'sent_count' => $sent,
                'failed_count' => $failed,
                'status' => Mailing::STATUS_SENT,
                'sent_at' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
            $mailing->update(['status' => Mailing::STATUS_FAILED]);

            throw $e;
        }
    }
}
