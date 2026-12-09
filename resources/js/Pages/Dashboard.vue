<script setup>
import { computed } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

/**
 * Дашборд партнёра/менеджера (п. 5.1 ТЗ): сводка по клиентам,
 * сделкам и начислениям за период.
 */
const props = defineProps({
    metrics: { type: Object, default: null },
    restricted: { type: Boolean, default: false },
    stages: { type: Array, default: () => [] },
});

const page = usePage();
const user = computed(() => page.props.auth.user);

const periods = [
    { days: 7, label: '7 дней' },
    { days: 30, label: '30 дней' },
    { days: 90, label: '90 дней' },
];

const currentDays = computed(() => props.metrics?.period_days ?? 30);

function setPeriod(days) {
    router.get('/dashboard', { days }, { preserveState: true, preserveScroll: true });
}

const money = (value) =>
    new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'RUB', maximumFractionDigits: 0 })
        .format(value || 0);

const number = (value) => new Intl.NumberFormat('ru-RU').format(value || 0);
</script>

<template>
    <AppLayout>
        <template #header>
            <h1 class="text-xl font-semibold">Дашборд</h1>
        </template>

        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-gray-900">Дашборд</h1>
                <p class="mt-0.5 text-sm text-gray-500">
                    {{ user?.name }} · {{ user?.role_label }}
                </p>
            </div>

            <!-- Переключатель периода -->
            <div v-if="metrics" class="flex rounded-lg border border-gray-300 bg-white p-1">
                <button
                    v-for="period in periods"
                    :key="period.days"
                    type="button"
                    class="rounded-md px-3 py-1.5 text-sm font-medium transition-colors"
                    :class="currentDays === period.days
                        ? 'bg-brand-600 text-white'
                        : 'text-gray-600 hover:bg-gray-50'"
                    @click="setPeriod(period.days)"
                >
                    {{ period.label }}
                </button>
            </div>
        </div>

        <!-- Ограниченный доступ (бухгалтер / клиент) -->
        <div v-if="restricted" class="card p-8 text-center">
            <h2 class="text-lg font-semibold text-gray-900">Модуль в разработке</h2>
            <p class="mx-auto mt-2 max-w-md text-sm text-gray-500">
                Ваша роль не работает с CRM-модулем. Отчёты для бухгалтера и личный кабинет
                клиента появятся на Этапах 3–4 ТЗ.
            </p>
        </div>

        <template v-else-if="metrics">
            <!-- Ключевые показатели -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="card p-5">
                    <p class="text-sm text-gray-500">Клиенты всего</p>
                    <p class="mt-1 text-3xl font-bold text-gray-900">{{ number(metrics.clients.total) }}</p>
                    <p class="mt-1 text-sm text-green-600">
                        +{{ number(metrics.clients.new) }} за период
                    </p>
                </div>

                <div class="card p-5">
                    <p class="text-sm text-gray-500">Сделки за период</p>
                    <p class="mt-1 text-3xl font-bold text-gray-900">{{ number(metrics.deals.period_count) }}</p>
                    <p class="mt-1 text-sm text-gray-500">
                        {{ money(metrics.deals.period_sum) }}
                    </p>
                </div>

                <div class="card p-5">
                    <p class="text-sm text-gray-500">Задачи в работе</p>
                    <p class="mt-1 text-3xl font-bold text-gray-900">{{ number(metrics.tasks.open) }}</p>
                    <p
                        class="mt-1 text-sm"
                        :class="metrics.tasks.overdue > 0 ? 'text-red-600' : 'text-gray-500'"
                    >
                        просрочено: {{ number(metrics.tasks.overdue) }}
                    </p>
                </div>

                <div class="card p-5">
                    <p class="text-sm text-gray-500">Начисления за период</p>
                    <p class="mt-1 text-3xl font-bold text-gray-900">{{ money(metrics.accruals.sum) }}</p>
                    <p class="mt-1 text-sm text-gray-500">
                        {{ number(metrics.accruals.count) }} расчётов
                    </p>
                </div>
            </div>

            <!-- Разбивка сделок по статусам -->
            <div class="card mt-6 overflow-hidden">
                <div class="border-b border-gray-200 px-5 py-4">
                    <h2 class="text-sm font-semibold text-gray-900">
                        Сделки по статусам за {{ metrics.period_days }} дней
                    </h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-5 py-3 text-left font-medium text-gray-500">Статус</th>
                                <th class="px-5 py-3 text-right font-medium text-gray-500">Кол-во</th>
                                <th class="px-5 py-3 text-right font-medium text-gray-500">Сумма</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="row in metrics.deals.by_status" :key="row.status">
                                <td class="px-5 py-3 text-gray-900">{{ row.label }}</td>
                                <td class="px-5 py-3 text-right text-gray-700">{{ number(row.count) }}</td>
                                <td class="px-5 py-3 text-right text-gray-700">{{ money(row.sum) }}</td>
                            </tr>
                        </tbody>
                        <tfoot class="bg-gray-50 font-semibold">
                            <tr>
                                <td class="px-5 py-3 text-gray-900">Всего за период</td>
                                <td class="px-5 py-3 text-right text-gray-900">
                                    {{ number(metrics.deals.period_count) }}
                                </td>
                                <td class="px-5 py-3 text-right text-gray-900">
                                    {{ money(metrics.deals.period_sum) }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Этапы строительства -->
            <div v-if="stages.length" class="card mt-6 p-5">
                <h2 class="text-sm font-semibold text-gray-900">Этапы строительства</h2>
                <div class="mt-3 flex flex-wrap gap-2">
                    <span
                        v-for="stage in stages"
                        :key="stage.id"
                        class="rounded-full bg-brand-50 px-3 py-1 text-sm text-brand-700"
                    >
                        {{ stage.name }}
                    </span>
                </div>
            </div>
        </template>
    </AppLayout>
</template>
