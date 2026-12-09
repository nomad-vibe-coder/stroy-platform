<?php

namespace App\Http\Controllers\Api;

use App\Enums\DealStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeDealStatusRequest;
use App\Http\Requests\StoreDealRequest;
use App\Http\Resources\DealResource;
use App\Models\Client;
use App\Models\Deal;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

/**
 * CRM: сделки — ввод вручную, список с фильтрами,
 * конечный автомат статусов (п. 5.1 → 5.3 ТЗ).
 *
 * Сделки не удаляются: финансовая история меняется статусом.
 */
class DealController extends Controller
{
    /**
     * Список сделок с фильтрами: статус, клиент, категория, период.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Deal::class);

        /** @var \App\Models\User $user */
        $user = $request->user();

        $query = Deal::query()
            ->visibleTo($user)
            ->applyFilters($request->query(), $user)
            ->with([
                'client:id,name',
                'category:id,name',
                'partner:id,name',
                'manager:id,name',
            ]);

        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        return DealResource::collection(
            $query->orderByDesc('deal_date')->orderByDesc('id')->paginate($perPage)
        );
    }

    /**
     * Ввод сделки вручную (п. 5.1 ТЗ).
     */
    public function store(StoreDealRequest $request): JsonResponse
    {
        /** @var \App\Models\User $user */
        $user = $request->user();

        $data = $request->validated();

        $client = Client::findOrFail($data['client_id']);

        // Клиент должен быть в зоне видимости создающего
        $this->authorize('view', $client);

        // Компания сделки: партнёр/менеджер — своя,
        // админ — выбранная компания или компания клиента
        if ($user->isPartner() || $user->isPartnerManager()) {
            $data['partner_id'] = $user->partner_id;
        } elseif (empty($data['partner_id'])) {
            $data['partner_id'] = $client->assigned_partner_id;
        }

        $data['manager_id'] = $user->isPartnerManager()
            ? $user->id
            : $client->assigned_manager_id;

        $data['status'] = DealStatus::New->value;
        $data['created_by'] = $user->id;

        $deal = Deal::create($data);

        AuditLogger::log('deal.create', $deal, null, ['amount' => $deal->amount]);

        return (new DealResource(
            $deal->load('client:id,name', 'category:id,name', 'partner:id,name', 'manager:id,name')
        ))->response()->setStatusCode(201);
    }

    /**
     * Карточка сделки.
     */
    public function show(Request $request, Deal $deal): DealResource
    {
        $this->authorize('view', $deal);

        $deal->load([
            'client:id,name,phone,email',
            'category:id,name',
            'partner:id,name',
            'manager:id,name',
            'creator:id,name',
            'commissionCalculation',
        ]);

        return new DealResource($deal);
    }

    /**
     * Смена статуса: «новая → подтверждена → оплачена → закрыта/отменена»
     * (конечный автомат, п. 5.3 ТЗ).
     */
    public function updateStatus(ChangeDealStatusRequest $request, Deal $deal): DealResource
    {
        $data = $request->validated();
        $newStatus = DealStatus::from($data['status']);

        if (! $deal->canTransitionTo($newStatus)) {
            throw ValidationException::withMessages([
                'status' => sprintf(
                    'Переход «%s» → «%s» не разрешён. Доступны: %s.',
                    $deal->status->label(),
                    $newStatus->label(),
                    implode(', ', array_map(
                        fn (DealStatus $s) => $s->label(),
                        $deal->status->allowedTransitions()
                    ))
                ),
            ]);
        }

        $old = ['status' => $deal->status->value];

        $deal->transitionTo($newStatus);

        // Комментарий к смене статуса добавляется к существующему
        if (! empty($data['comment'])) {
            $deal->update([
                'comment' => trim(($deal->comment ? $deal->comment."\n" : '').$data['comment']),
            ]);
        }

        AuditLogger::log('deal.status_change', $deal, $old, ['status' => $deal->status->value]);

        return new DealResource(
            $deal->load('client:id,name', 'category:id,name', 'partner:id,name', 'manager:id,name')
        );
    }
}
