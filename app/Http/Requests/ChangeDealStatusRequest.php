<?php

namespace App\Http\Requests;

use App\Models\Deal;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Смена статуса сделки: конечный автомат
 * «новая → подтверждена → оплачена → закрыта/отменена» (п. 5.3 ТЗ).
 */
class ChangeDealStatusRequest extends FormRequest
{
    /**
     * Правила доступа: редактирование своей сделки (DealPolicy).
     */
    public function authorize(): bool
    {
        $deal = $this->route('deal');

        return $deal instanceof Deal
            ? $this->user()?->can('update', $deal) ?? false
            : false;
    }

    /**
     * Правила валидации.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'in:new,confirmed,paid,closed,cancelled'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
