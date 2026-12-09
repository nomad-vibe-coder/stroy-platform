<?php

namespace App\Services\Crm;

use App\Models\Client;
use App\Models\ConstructionStage;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Доска канбан: клиенты по этапам строительства (п. 2, 5.1 ТЗ).
 *
 * Используется API-контроллером и веб-страницей Inertia.
 */
class KanbanBoard
{
    /**
     * Колонки доски: этапы + клиенты без этапа.
     *
     * @return array{
     *     stages: Collection<int, array{stage: ConstructionStage, clients: Collection<int, Client>}>,
     *     unstaged: Collection<int, Client>
     * }
     */
    public static function for(User $user): array
    {
        $stages = ConstructionStage::query()
            ->orderBy('sort_order')
            ->get();

        $clients = Client::query()
            ->visibleTo($user)
            ->with('stage:id,name,code,sort_order')
            ->orderBy('name')
            ->get();

        $byStage = $clients->groupBy('stage_id');

        return [
            'stages' => $stages->map(fn (ConstructionStage $stage) => [
                'stage' => $stage,
                'clients' => $byStage->get($stage->id, collect()),
            ])->values(),
            // Клиенты ещё не привязанные к этапу (колонка «Без этапа»)
            'unstaged' => $byStage->get(null, collect()),
        ];
    }
}
