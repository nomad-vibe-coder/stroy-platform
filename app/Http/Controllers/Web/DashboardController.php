<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ConstructionStage;
use App\Services\Crm\DashboardMetrics;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Дашборд партнёра/менеджера (п. 5.1 ТЗ): сводка по клиентам,
 * сделкам и начислениям за период.
 *
 * Бухгалтер и клиент получают ограниченную страницу
 * (модули появятся на Этапах 3–4 ТЗ).
 */
class DashboardController extends Controller
{
    /**
     * Страница дашборда.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        // Метрики доступны ролям CRM (политика ClientPolicy::viewAny)
        $canCrm = $user->can('viewAny', Client::class);

        $days = (int) $request->integer('days', 30);

        return Inertia::render('Dashboard', [
            'metrics' => $canCrm ? DashboardMetrics::for($user, $days) : null,
            'restricted' => ! $canCrm,
            'stages' => $canCrm
                ? ConstructionStage::query()->orderBy('sort_order')->get(['id', 'name', 'code', 'sort_order'])
                : collect(),
        ]);
    }
}
