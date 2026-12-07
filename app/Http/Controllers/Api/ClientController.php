<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ClientResource;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * CRM: список клиентов и карточка клиента (п. 5.1 ТЗ).
 *
 * Скоупинг по ролям (матрица прав, раздел 4 ТЗ):
 *  - админ — все клиенты;
 *  - партнёр — только свои (assigned_partner_id);
 *  - менеджер партнёра — только назначенные (assigned_manager_id);
 *  - бухгалтер и клиент — доступ закрыт (403).
 */
class ClientController extends Controller
{
    /**
     * Список клиентов с фильтрами и поиском.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Client::class);

        /** @var \App\Models\User $user */
        $user = $request->user();

        $query = Client::query()->with([
            'stage:id,name,code,sort_order',
            'partner:id,name',
            'manager:id,name',
        ]);

        // Скоупинг по роли
        if ($user->isPartner()) {
            // Партнёр без привязки к компании не видит ничего
            // (защита от IS NULL-скоупа)
            $query->whereNotNull('assigned_partner_id')
                ->where('assigned_partner_id', $user->partner_id);
        } elseif ($user->isPartnerManager()) {
            $query->whereNotNull('assigned_manager_id')
                ->where('assigned_manager_id', $user->id);
        }

        // Фильтр по этапу строительства
        if ($request->filled('stage_id')) {
            $query->where('stage_id', $request->integer('stage_id'));
        }

        // Фильтр по партнёру (только админ)
        if ($request->filled('partner_id') && $user->isAdmin()) {
            $query->where('assigned_partner_id', $request->integer('partner_id'));
        }

        // Фильтр: клиенты с покупками после указанной даты
        // (кривая дата из query не должна ронять запрос)
        $purchasedSince = $request->query('purchased_since');
        if (is_string($purchasedSince) && strtotime($purchasedSince) !== false) {
            $query->whereDate(
                'last_purchase_at',
                '>=',
                date('Y-m-d', strtotime($purchasedSince))
            );
        }

        // Поиск: имя, телефон, email (п. 5.1 ТЗ)
        if ($search = trim((string) $request->query('q'))) {
            // ilike — регистронезависимый поиск в PostgreSQL;
            // в тестах (sqlite) используется LIKE
            $operator = $query->getQuery()->getConnection()->getDriverName() === 'pgsql'
                ? 'ilike'
                : 'like';

            $query->where(function ($q) use ($search, $operator) {
                $q->where('name', $operator, "%{$search}%")
                    ->orWhere('phone', $operator, "%{$search}%")
                    ->orWhere('email', $operator, "%{$search}%");
            });
        }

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
            'stageHistory.toStage',
        ]);

        return new ClientResource($client);
    }
}
