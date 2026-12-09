<?php

namespace App\Http\Requests;

use App\Models\Client;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Создание карточки клиента (п. 5.1 ТЗ).
 */
class StoreClientRequest extends FormRequest
{
    /**
     * Правила доступа: роли с правом создания (политика ClientPolicy).
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Client::class) ?? false;
    }

    /**
     * Правила валидации.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'stage_id' => ['nullable', 'integer', 'exists:construction_stages,id'],
            'source' => ['nullable', 'string', 'max:64'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'assigned_partner_id' => ['nullable', 'integer', 'exists:partners,id'],
            'assigned_manager_id' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }
}
