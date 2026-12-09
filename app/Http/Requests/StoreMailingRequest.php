<?php

namespace App\Http\Requests;

use App\Models\Mailing;
use Illuminate\Foundation\Http\FormRequest;

/**
 * E-mail-рассылка клиентам (п. 5.1 → 5.5 ТЗ).
 */
class StoreMailingRequest extends FormRequest
{
    /**
     * Правила доступа: роли CRM (MailingPolicy).
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Mailing::class) ?? false;
    }

    /**
     * Правила валидации.
     *
     * scope: my — клиенты отправителя (партнёр/менеджер),
     *        all — все клиенты (только администратор).
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:20000'],
            'scope' => ['nullable', 'in:my,all'],
            'stage_id' => ['nullable', 'integer', 'exists:construction_stages,id'],
            'source' => ['nullable', 'string', 'max:64'],
        ];
    }
}
