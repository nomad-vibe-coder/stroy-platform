<?php

namespace App\Http\Controllers\Web;

use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeTaskStatusRequest;
use App\Http\Requests\StoreTaskRequest;
use App\Models\Client;
use App\Models\Task;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Задачи и напоминания в веб-интерфейсе: создание, список
 * с фильтрами (включая просроченные), смена статуса (п. 5.1 ТЗ).
 */
class TaskController extends Controller
{
    /**
     * Список задач с фильтрами: статус, клиент, просроченные, срок.
     */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Task::class);

        $user = $request->user();

        $tasks = Task::query()
            ->visibleTo($user)
            ->applyFilters($request->query())
            ->with([
                'client:id,name,phone',
                'assignee:id,name',
            ])
            ->orderBy('due_date')
            ->orderBy('id')
            ->paginate(min(max($request->integer('per_page', 20), 1), 100))
            ->withQueryString();

        return Inertia::render('Tasks/Index', [
            'tasks' => $tasks,
            // Для формы создания: клиенты в зоне видимости
            'clients' => Client::query()
                ->visibleTo($user)
                ->orderBy('name')
                ->get(['id', 'name']),
            'filters' => $request->only(['status', 'client_id', 'overdue', 'due_before']),
            'can' => ['create' => $user->can('create', Task::class)],
        ]);
    }

    /**
     * Создание задачи/напоминания, привязка к клиенту.
     */
    public function store(StoreTaskRequest $request): RedirectResponse
    {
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

        return back()->with('success', 'Задача создана.');
    }

    /**
     * Смена статуса задачи (выполнена / в работе / отменена).
     */
    public function updateStatus(ChangeTaskStatusRequest $request, Task $task): RedirectResponse
    {
        $newStatus = TaskStatus::from($request->validated()['status']);

        $old = ['status' => $task->status->value];

        $task->status = $newStatus;

        // Факт выполнения фиксируется автоматически
        if ($newStatus === TaskStatus::Done) {
            $task->completed_at = $task->completed_at ?? now();
        } elseif ($old['status'] === TaskStatus::Done->value) {
            $task->completed_at = null;
        }

        $task->save();

        AuditLogger::log('task.status_change', $task, $old, ['status' => $task->status->value]);

        return back()->with('success', 'Статус задачи изменён: '.$task->status->label().'.');
    }
}
