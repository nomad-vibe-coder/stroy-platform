<?php

namespace App\Mail;

use App\Models\Client;
use App\Models\Mailing;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Письмо рассылки для одного получателя (п. 5.5 ТЗ).
 *
 * Отправляется из SendMailingJob (очередь), письмо не ставится
 * в очередь повторно — вся рассылка уже является задачей очереди.
 */
class MailingMessage extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Создать новое сообщение.
     */
    public function __construct(
        public Mailing $mailing,
        public Client $client,
    ) {
    }

    /**
     * Конверт (тема письма).
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->mailing->subject,
        );
    }

    /**
     * Содержимое письма.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.mailing',
            with: [
                'mailing' => $this->mailing,
                'client' => $this->client,
            ],
        );
    }
}
