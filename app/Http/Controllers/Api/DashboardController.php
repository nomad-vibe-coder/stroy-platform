<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Crm\DashboardMetrics;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Дашборд партнёра/менеджера: сводка по клиентам, сделкам
 * и начислениям за период (п. 5.1 ТЗ).
 */
class DashboardController extends Controller
{
    /**
     * Метрики за период (7 / 30 / 90 дней).
     */
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', \App\Models\Client::class);

        $days = (int) $request->integer('days', 30);

        return response()->json(
            DashboardMetrics::for($request->user(), $days)
        );
    }
}
