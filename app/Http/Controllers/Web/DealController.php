<?php

namespace App\Http\Controllers\Web;

use App\Enums\DealStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeDealStatusRequest;
use App\Http\Requests\StoreDealRequest;
use App\Models\Client;
use App\Models\Deal;
use App\Models\ProductCategory;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Сделки в веб-интерфейсе: ввод вручную, список с фильтрами,
 * конечный автомат статусов (п. 5.1 → 5.3 ТЗ).
 */
class DealController extends Controller
{
    /**
     * Список сделок с фильтрами: статус, клиент, категория, период.
     */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Deal::class);

        $user = $request->user();

        $deals = Deal::query()
            ->visibleTo($user)
            ->applyFilters($request->query(), $user)
            ->with([
                'client:id,name',
                'category:id,name',
                'partner:id,name',
                'manager:id,name',
            ])
            ->orderByDesc('deal_date')
            ->orderByDesc('id')
            ->paginate(min(max($request->integer('per_page', 15), 1), 100))
            ->withQueryString();

        return Inertia::render('Deals/Index', [
            'deals' => $deals,
            'categories' => ProductCategory::query()->orderBy('sort_order')->get(['id', 'name']),
            // Для формы создания: клиенты в зоне видимости
            'clients' => Client::query()
                ->visibleTo($user)
                ->orderBy('name')
                ->get(['id', 'name']),
            'filters' => $request->only(['status', 'client_id', 'category_id', 'date_from', 'date_to', 'q']),
            'can' => ['create' => $user->can('create', Deal::class)],
        ]);
    }

    /**
     * Ввод сделки вручную.
     */
    public function store(StoreDealRequest $request): RedirectResponse
    {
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

        return back()->with('success', 'Сделка создана.');
    }

    /**
     * Смена статуса: «новая → подтверждена → оплачена → закрыта/отменена».
     */
    public function updateStatus(ChangeDealStatusRequest $request, Deal $deal): RedirectResponse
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

        return back()->with('success', 'Статус сделки изменён: '.$deal->status->label().'.');
    }
}
