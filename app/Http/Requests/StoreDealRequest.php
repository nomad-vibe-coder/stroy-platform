<?php

namespace App\Http\Requests;

use App\Models\Deal;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Ввод сделки вручную (п. 5.1 → 5.3 ТЗ).
 */
class StoreDealRequest extends FormRequest
{
    /**
     * Правила доступа: админ, партнёр, менеджер (DealPolicy).
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Deal::class) ?? false;
    }

    /**
     * Правила валидации.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999.99'],
            'category_id' => ['required', 'integer', 'exists:product_categories,id'],
            'deal_date' => ['required', 'date'],
            'source' => ['required', 'in:manual,qr,import'],
            'comment' => ['nullable', 'string', 'max:2000'],
            // Для администратора: сделка от лица выбранной компании
            'partner_id' => ['nullable', 'integer', 'exists:partners,id'],
        ];
    }
}
