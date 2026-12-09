<?php

namespace App\Http\Requests;

use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Редактирование карточки клиента (п. 5.1 ТЗ).
 */
class UpdateClientRequest extends FormRequest
{
    /**
     * Правила доступа: видит карточку — может редактировать.
     */
    public function authorize(): bool
    {
        $client = $this->route('client');

        return $client instanceof Client
            ? $this->user()?->can('update', $client) ?? false
            : false;
    }

    /**
     * Правила валидации (частичное обновление).
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'source' => ['nullable', 'string', 'max:64'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'assigned_partner_id' => ['nullable', 'integer', 'exists:partners,id'],
            'assigned_manager_id' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }
}
