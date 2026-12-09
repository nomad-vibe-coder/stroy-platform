<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ClientResource;
use App\Http\Resources\StageResource;
use App\Services\Crm\KanbanBoard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Канбан-доска CRM: клиенты по этапам строительства (п. 2, 5.1 ТЗ).
 *
 * Drag-and-drop на фронтенде передаёт смену этапа
 * в PATCH /api/clients/{client}/stage.
 */
class KanbanController extends Controller
{
    /**
     * Колонки доски: этапы + клиенты без этапа.
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', \App\Models\Client::class);

        $board = KanbanBoard::for($request->user());

        return response()->json([
            'stages' => $board['stages']->map(fn (array $column) => [
                'stage' => new StageResource($column['stage']),
                'clients' => ClientResource::collection($column['clients']),
            ])->values(),
            'unstaged' => ClientResource::collection($board['unstaged']),
        ]);
    }
}
