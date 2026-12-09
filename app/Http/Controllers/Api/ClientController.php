<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Http\Resources\ClientResource;
use App\Models\Client;
use App\Models\ClientStageHistory;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Validator;

/**
 * CRM: клиенты — список, карточка, создание, правка,
 * смена этапа (канбан) — п. 5.1 ТЗ.
 *
 * Скоупинг по ролям вынесен в Client::scopeVisibleTo
 * (общий с веб-контроллерами Inertia).
 */
class ClientController extends Controller
{
    /**
     * Список клиентов с фильтрами и поиском (п. 5.1 ТЗ):
     * этап, дата последней покупки, сумма, источник.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Client::class);

        /** @var \App\Models\User $user */
        $user = $request->user();

        $query = Client::query()
            ->visibleTo($user)
            ->applyFilters($request->query(), $user)
            ->with([
                'stage:id,name,code,sort_order',
                'partner:id,name',
                'manager:id,name',
            ]);

        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        return ClientResource::collection(
            $query->orderByDesc('created_at')->paginate($perPage)
        );
    }

    /**
     * Карточка клиента: контакты, этап, история покупок, задачи.
     */
    public function show(Request $request, Client $client): ClientResource
    {
        $this->authorize('view', $client);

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

        return new ClientResource($client);
    }

    /**
     * Создание карточки клиента вручную.
     */
    public function store(StoreClientRequest $request): JsonResponse
    {
        /** @var \App\Models\User $user */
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

        return (new ClientResource(
            $client->load('stage', 'partner:id,name', 'manager:id,name')
        ))->response()->setStatusCode(201);
    }

    /**
     * Редактирование карточки: контакты, заметки, назначения (админ).
     */
    public function update(UpdateClientRequest $request, Client $client): ClientResource
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $data = $request->validated();

        // Переназначение клиента — только администратор
        if (! $user->isAdmin()) {
            unset($data['assigned_partner_id'], $data['assigned_manager_id']);
        }

        $old = $client->only(array_keys($data));

        $client->update($data);

        AuditLogger::log('client.update', $client, $old, $client->only(array_keys($data)));

        return new ClientResource(
            $client->load('stage', 'partner:id,name', 'manager:id,name')
        );
    }

    /**
     * Смена этапа строительства (канбан, п. 5.1 ТЗ).
     *
     * Фиксируется в истории: откуда → куда, кто изменил.
     */
    public function changeStage(Request $request, Client $client): ClientResource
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

        return new ClientResource(
            $client->load('stage', 'partner:id,name', 'manager:id,name', 'stageHistory.fromStage', 'stageHistory.toStage', 'stageHistory.changedBy:id,name')
        );
    }
}
