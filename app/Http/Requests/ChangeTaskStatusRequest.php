<?php

namespace App\Http\Requests;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Смена статуса задачи (выполнена / в работе / отменена).
 */
class ChangeTaskStatusRequest extends FormRequest
{
    /**
     * Правила доступа: редактирование задачи (TaskPolicy).
     */
    public function authorize(): bool
    {
        $task = $this->route('task');

        return $task instanceof Task
            ? $this->user()?->can('update', $task) ?? false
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
            'status' => ['required', 'in:open,in_progress,done,cancelled'],
        ];
    }
}
