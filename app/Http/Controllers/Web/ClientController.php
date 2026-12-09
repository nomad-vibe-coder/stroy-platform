<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Models\Client;
use App\Models\ClientStageHistory;
use App\Models\ConstructionStage;
use App\Models\ProductCategory;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;

/**
 * CRM-клиенты в веб-интерфейсе: список с фильтрами (п. 5.1 ТЗ),
 * карточка, создание, правка, смена этапа (канбан).
 *
 * Логика скоупов общая с API: Client::scopeVisibleTo / scopeApplyFilters.
 */
class ClientController extends Controller
{
    /**
     * Список клиентов с фильтрами и поиском (этап, дата последней
     * покупки, сумма, источник).
     */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Client::class);

        $user = $request->user();

        $clients = Client::query()
            ->visibleTo($user)
            ->applyFilters($request->query(), $user)
            ->with([
                'stage:id,name,code,sort_order',
                'partner:id,name',
                'manager:id,name',
            ])
            ->orderByDesc('created_at')
            ->paginate(min(max($request->integer('per_page', 15), 1), 100))
            ->withQueryString();

        return Inertia::render('Clients/Index', [
            'clients' => $clients,
            'stages' => ConstructionStage::query()->orderBy('sort_order')->get(['id', 'name', 'code', 'sort_order']),
            'filters' => $request->only(['q', 'stage_id', 'purchased_since', 'min_amount', 'source']),
            'can' => ['create' => $user->can('create', Client::class)],
        ]);
    }

    /**
     * Карточка клиента: контакты, этап, история покупок, задачи.
     */
    public function show(Request $request, Client $client): Response
    {
        $this->authorize('view', $client);

        $user = $request->user();

        $client->load([
            'stage',
            'partner:id,name',
            'manager:id,name',
            'deals' => fn ($q) => $q->with('category:id,name')->orderByDesc('deal_date'),
            'tasks' => fn ($q) => $q->orderBy('due_date'),
            'stageHistory.fromStage',
            'stageHistory.toStage',
            'stageHistory.changedBy:id,name',
        ]);

        return Inertia::render('Clients/Show', [
            'client' => $client,
            'stages' => ConstructionStage::query()->orderBy('sort_order')->get(['id', 'name', 'code', 'sort_order']),
            'categories' => ProductCategory::query()->orderBy('sort_order')->get(['id', 'name']),
            'can' => [
                'update' => $user->can('update', $client),
                'changeStage' => $user->can('changeStage', $client),
                'createDeal' => $user->can('create', \App\Models\Deal::class),
                'createTask' => $user->can('create', \App\Models\Task::class),
            ],
        ]);
    }

    /**
     * Создание карточки клиента вручную.
     */
    public function store(StoreClientRequest $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validated();

        // Назначения: партнёр/менеджер работают только со своей компанией
        if ($user->isPartner() || $user->isPartnerManager()) {
            $data['assigned_partner_id'] = $user->partner_id;
        }

        if ($user->isPartnerManager()) {
            $data['assigned_manager_id'] = $user->id;
        }

        $data['created_by'] = $user->id;

        $client = Client::create($data);

        AuditLogger::log('client.create', $client, null, ['name' => $client->name]);

        return redirect()
            ->route('clients.show', $client)
            ->with('success', 'Клиент создан.');
    }

    /**
     * Редактирование карточки: контакты, заметки, назначения (админ).
     */
    public function update(UpdateClientRequest $request, Client $client): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validated();

        // Переназначение клиента — только администратор
        if (! $user->isAdmin()) {
            unset($data['assigned_partner_id'], $data['assigned_manager_id']);
        }

        $old = $client->only(array_keys($data));

        $client->update($data);

        AuditLogger::log('client.update', $client, $old, $client->only(array_keys($data)));

        return back()->with('success', 'Карточка клиента обновлена.');
    }

    /**
     * Смена этапа строительства (канбан, п. 5.1 ТЗ) с фиксацией истории.
     */
    public function changeStage(Request $request, Client $client): RedirectResponse
    {
        $this->authorize('changeStage', $client);

        $validated = Validator::make($request->all(), [
            'stage_id' => ['nullable', 'integer', 'exists:construction_stages,id'],
            'comment' => ['nullable', 'string', 'max:500'],
        ])->validate();

        $newStageId = $validated['stage_id'] ?? null;

        if ($client->stage_id !== $newStageId) {
            $oldStageId = $client->stage_id;

            ClientStageHistory::create([
                'client_id' => $client->id,
                'from_stage_id' => $oldStageId,
                'to_stage_id' => $newStageId,
                'changed_by' => $request->user()->id,
                'comment' => $validated['comment'] ?? null,
            ]);

            $client->stage_id = $newStageId;
            $client->save();

            AuditLogger::log('client.stage_change', $client, ['stage_id' => $oldStageId], ['stage_id' => $newStageId]);
        }

        return back()->with('success', 'Этап изменён.');
    }
}
