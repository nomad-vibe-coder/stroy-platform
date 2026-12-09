<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Services\Crm\KanbanBoard;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Канбан-доска CRM: клиенты по этапам строительства (п. 2, 5.1 ТЗ).
 *
 * Drag-and-drop вызывает PATCH /clients/{client}/stage
 * (Web\ClientController::changeStage).
 */
class KanbanController extends Controller
{
    /**
     * Доска по умолчанию.
     */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Client::class);

        return Inertia::render('Kanban/Index', [
            'board' => KanbanBoard::for($request->user()),
        ]);
    }
}
