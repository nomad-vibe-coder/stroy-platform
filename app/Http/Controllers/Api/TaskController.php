<?php

namespace App\Http\Controllers\Api;

use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeTaskStatusRequest;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Client;
use App\Models\Task;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * CRM: задачи и напоминания — создание, список с фильтрами
 * (включая просроченные), смена статуса (п. 5.1 ТЗ).
 */
class TaskController extends Controller
{
    /**
     * Список задач с фильтрами: статус, клиент, просроченные, срок.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Task::class);

        /** @var \App\Models\User $user */
        $user = $request->user();

        $query = Task::query()
            ->visibleTo($user)
            ->applyFilters($request->query())
            ->with([
                'client:id,name,phone',
                'assignee:id,name',
            ]);

        $perPage = min(max($request->integer('per_page', 20), 1), 100);

        return TaskResource::collection(
            $query->orderBy('due_date')->orderBy('id')->paginate($perPage)
        );
    }

    /**
     * Создание задачи/напоминания, привязка к клиенту.
     */
    public function store(StoreTaskRequest $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $data = $request->validated();

        $client = Client::findOrFail($data['client_id']);

        // Клиент должен быть в зоне видимости создающего
        $this->authorize('view', $client);

        $data['partner_id'] = $client->assigned_partner_id ?? $user->partner_id;
        $data['assigned_to'] = $data['assigned_to'] ?? $user->id;
        $data['created_by'] = $user->id;
        $data['status'] = $data['status'] ?? TaskStatus::Open->value;

        if ($data['status'] === TaskStatus::Done->value) {
            $data['completed_at'] = now();
        }

        $task = Task::create($data);

        AuditLogger::log('task.create', $task, null, ['title' => $task->title]);

        return (new TaskResource(
            $task->load('client:id,name,phone', 'assignee:id,name')
        ))->response()->setStatusCode(201);
    }

    /**
     * Смена статуса задачи (выполнена / в работе / отменена).
     */
    public function updateStatus(ChangeTaskStatusRequest $request, Task $task): TaskResource
    {
        $newStatus = TaskStatus::from($request->validated()['status']);

        $old = ['status' => $task->status->value];

        $task->status = $newStatus;

        // Факт выполнения фиксируется автоматически
        if ($newStatus === TaskStatus::Done) {
            $task->completed_at = $task->completed_at ?? now();
        } elseif ($old['status'] === TaskStatus::Done->value) {
            // Задача возвращена в работу — отметка снимается
            $task->completed_at = null;
        }

        $task->save();

        AuditLogger::log('task.status_change', $task, $old, ['status' => $task->status->value]);

        return new TaskResource(
            $task->load('client:id,name,phone', 'assignee:id,name')
        );
    }
}
