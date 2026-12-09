<?php

namespace App\Services\Crm;

use App\Enums\DealStatus;
use App\Models\Client;
use App\Models\CommissionCalculation;
use App\Models\Deal;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Сводка для дашборда партнёра/менеджера (п. 5.1 ТЗ):
 * клиенты, сделки и начисления за период.
 *
 * Используется и API-контроллером, и веб-страницей Inertia —
 * единая точка расчёта метрик.
 */
class DashboardMetrics
{
    /**
     * Метрики за период в днях (7 / 30 / 90).
     *
     * @return array<string, mixed>
     */
    public static function for(User $user, int $days = 30): array
    {
        $days = in_array($days, [7, 30, 90], true) ? $days : 30;
        $from = now()->subDays($days)->startOfDay();

        $clients = Client::query()->visibleTo($user);
        $deals = Deal::query()->visibleTo($user);
        $tasks = Task::query()->visibleTo($user);

        // --- Клиенты ---
        $clientsTotal = (clone $clients)->count();
        $clientsNew = (clone $clients)->where('created_at', '>=', $from)->count();

        // --- Сделки за период (по дате сделки) ---
        $periodDeals = (clone $deals)->whereDate('deal_date', '>=', $from->toDateString());

        $dealsPeriodCount = (clone $periodDeals)->count();
        $dealsPeriodSum = (float) (clone $periodDeals)->sum('amount');
        $dealsTotalSum = (float) (clone $deals)->sum('amount');

        // Разбивка по статусам за период
        $byStatus = (clone $periodDeals)
            ->select('status', DB::raw('COUNT(*) as deals_count'), DB::raw('SUM(amount) as deals_sum'))
            ->groupBy('status')
            ->get()
            ->keyBy(fn ($row) => $row->status->value);

        $dealsByStatus = collect(DealStatus::cases())
            ->map(function (DealStatus $status) use ($byStatus) {
                $row = $byStatus->get($status->value);

                return [
                    'status' => $status->value,
                    'label' => $status->label(),
                    'count' => (int) ($row->deals_count ?? 0),
                    'sum' => (float) ($row->deals_sum ?? 0),
                ];
            })
            ->values()
            ->all();

        // --- Задачи ---
        $tasksOpen = (clone $tasks)
            ->whereIn('status', ['open', 'in_progress'])
            ->count();

        $tasksOverdue = (clone $tasks)
            ->whereDate('due_date', '<', now()->toDateString())
            ->whereIn('status', ['open', 'in_progress'])
            ->count();

        // --- Начисления комиссий за период (п. 5.3 ТЗ, раздел4) ---
        $accruals = CommissionCalculation::query();

        if ($user->isPartner() || $user->isPartnerManager()) {
            $accruals->whereNotNull('partner_id')
                ->where('partner_id', $user->partner_id);
        } elseif (! $user->isAdmin() && ! $user->isAccountant()) {
            $accruals->whereRaw('1 = 0');
        }

        $accrualsPeriod = (clone $accruals)->where('created_at', '>=', $from);

        return [
            'period_days' => $days,
            'clients' => [
                'total' => $clientsTotal,
                'new' => $clientsNew,
            ],
            'deals' => [
                'period_count' => $dealsPeriodCount,
                'period_sum' => $dealsPeriodSum,
                'total_sum' => $dealsTotalSum,
                'by_status' => $dealsByStatus,
            ],
            'tasks' => [
                'open' => $tasksOpen,
                'overdue' => $tasksOverdue,
            ],
            'accruals' => [
                'count' => (int) (clone $accrualsPeriod)->count(),
                'sum' => (float) (clone $accrualsPeriod)->sum('commission_amount'),
            ],
        ];
    }
}
