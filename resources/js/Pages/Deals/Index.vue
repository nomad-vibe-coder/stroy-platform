<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Modal from '@/Components/Modal.vue';
import Pagination from '@/Components/Pagination.vue';

/**
 * Сделки (п. 5.1 → 5.3 ТЗ): ввод вручную, фильтры,
 * конечный автомат статусов «новая → подтверждена → оплачена →
 * закрыта/отменена».
 */
const props = defineProps({
    deals: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
    clients: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    can: { type: Object, default: () => ({}) },
});

// Конечный автомат статусов (дублирует DealStatus::allowedTransitions)
const TRANSITIONS = {
    new: ['confirmed', 'cancelled'],
    confirmed: ['paid', 'cancelled'],
    paid: ['closed'],
    closed: [],
    cancelled: [],
};

const STATUSES = {
    new: { label: 'Новая', cls: 'bg-gray-100 text-gray-700' },
    confirmed: { label: 'Подтверждена', cls: 'bg-blue-50 text-blue-700' },
    paid: { label: 'Оплачена', cls: 'bg-amber-50 text-amber-700' },
    closed: { label: 'Закрыта', cls: 'bg-green-50 text-green-700' },
    cancelled: { label: 'Отменена', cls: 'bg-red-50 text-red-700' },
};

const filters = reactive({
    status: props.filters.status || '',
    client_id: props.filters.client_id || '',
    category_id: props.filters.category_id || '',
    date_from: props.filters.date_from || '',
    date_to: props.filters.date_to || '',
    q: props.filters.q || '',
});

function applyFilters() {
    const query = {};
    Object.entries(filters).forEach(([key, value]) => {
        if (value !== '' && value !== null) query[key] = value;
    });
    router.get('/deals', query, { preserveState: true, preserveScroll: true, replace: true });
}

function resetFilters() {
    Object.keys(filters).forEach((key) => {
        filters[key] = '';
    });
    applyFilters();
}

function changeStatus(deal, status) {
    router.patch(`/deals/${deal.id}/status`, { status }, { preserveScroll: true });
}

// --- Новая сделка ---
const createOpen = ref(false);
const form = useForm({
    client_id: '',
    amount: '',
    category_id: '',
    deal_date: new Date().toISOString().slice(0, 10),
    source: 'manual',
    comment: '',
});

function submitCreate() {
    form.post('/deals', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            form.reset('client_id', 'amount', 'category_id', 'comment');
        },
    });
}

const money = (value) =>
    new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'RUB', maximumFractionDigits: 0 })
        .format(value || 0);
const date = (value) => (value ? new Date(value).toLocaleDateString('ru-RU') : '—');
</script>

<template>
    <AppLayout>
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-gray-900">Сделки</h1>
                <p class="mt-0.5 text-sm text-gray-500">
                    Всего: {{ deals.total }} · страница {{ deals.current_page }} из {{ deals.last_page }}
                </p>
            </div>
            <button v-if="can.create" type="button" class="btn btn-primary" @click="createOpen = true">
                + Новая сделка
            </button>
        </div>

        <!-- Фильтры -->
        <div class="card mb-6 p-4">
            <form class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-6" @submit.prevent="applyFilters">
                <div>
                    <label class="label" for="f-status">Статус</label>
                    <select id="f-status" v-model="filters.status" class="input">
                        <option value="">Все</option>
                        <option v-for="(meta, key) in STATUSES" :key="key" :value="key">
                            {{ meta.label }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="label" for="f-client">Клиент</label>
                    <select id="f-client" v-model="filters.client_id" class="input">
                        <option value="">Все</option>
                        <option v-for="client in clients" :key="client.id" :value="client.id">
                            {{ client.name }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="label" for="f-category">Категория</label>
                    <select id="f-category" v-model="filters.category_id" class="input">
                        <option value="">Все</option>
                        <option v-for="category in categories" :key="category.id" :value="category.id">
                            {{ category.name }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="label" for="f-from">Период с</label>
                    <input id="f-from" v-model="filters.date_from" type="date" class="input">
                </div>
                <div>
                    <label class="label" for="f-to">по</label>
                    <input id="f-to" v-model="filters.date_to" type="date" class="input">
                </div>
                <div>
                    <label class="label" for="f-q">Поиск</label>
                    <input
                        id="f-q"
                        v-model="filters.q"
                        type="search"
                        class="input"
                        placeholder="Клиент, комментарий"
                    >
                </div>

                <div class="flex gap-2 sm:col-span-2 xl:col-span-6">
                    <button type="submit" class="btn btn-primary">Применить</button>
                    <button type="button" class="btn btn-secondary" @click="resetFilters">
                        Сбросить
                    </button>
                </div>
            </form>
        </div>

        <!-- Таблица -->
        <div class="card overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Дата</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Клиент</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Категория</th>
                        <th class="px-4 py-3 text-right font-medium text-gray-500">Сумма</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Статус</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Действия</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-for="deal in deals.data" :key="deal.id" class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-gray-700">{{ date(deal.deal_date) }}</td>
                        <td class="px-4 py-3">
                            <a
                                v-if="deal.client"
                                :href="`/clients/${deal.client_id}`"
                                class="font-medium text-gray-900 hover:text-brand-600"
                            >
                                {{ deal.client.name }}
                            </a>
                            <span v-else class="text-gray-400">—</span>
                            <p v-if="deal.partner" class="text-xs text-gray-400">
                                {{ deal.partner.name }}
                            </p>
                        </td>
                        <td class="px-4 py-3 text-gray-600">{{ deal.category?.name || '—' }}</td>
                        <td class="px-4 py-3 text-right font-medium text-gray-900">
                            {{ money(deal.amount) }}
                        </td>
                        <td class="px-4 py-3">
                            <span
                                class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium"
                                :class="STATUSES[deal.status]?.cls"
                            >
                                {{ deal.status_label || STATUSES[deal.status]?.label }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                <button
                                    v-for="target in TRANSITIONS[deal.status] || []"
                                    :key="target"
                                    type="button"
                                    class="rounded border px-2 py-1 text-xs transition-colors"
                                    :class="target === 'cancelled'
                                        ? 'border-red-200 text-red-600 hover:bg-red-50'
                                        : 'border-gray-200 text-gray-600 hover:bg-gray-50'"
                                    @click="changeStatus(deal, target)"
                                >
                                    → {{ STATUSES[target].label }}
                                </button>
                                <span
                                    v-if="!(TRANSITIONS[deal.status] || []).length"
                                    class="text-xs text-gray-300"
                                >
                                    финальный статус
                                </span>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="!deals.data.length">
                        <td colspan="6" class="px-4 py-8 text-center text-gray-400">
                            Сделки не найдены.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination :paginator="deals" />

        <!-- Модалка создания -->
        <Modal :show="createOpen" title="Новая сделка" @close="createOpen = false">
            <form class="space-y-4" @submit.prevent="submitCreate">
                <div>
                    <label class="label" for="n-client">Клиент *</label>
                    <select id="n-client" v-model="form.client_id" required class="input">
                        <option value="" disabled>Выберите клиента</option>
                        <option v-for="client in clients" :key="client.id" :value="client.id">
                            {{ client.name }}
                        </option>
                    </select>
                    <p v-if="form.errors.client_id" class="mt-1 text-sm text-red-600">
                        {{ form.errors.client_id }}
                    </p>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="n-amount">Сумма, ₽ *</label>
                        <input
                            id="n-amount"
                            v-model="form.amount"
                            type="number"
                            min="0.01"
                            step="0.01"
                            required
                            class="input"
                            placeholder="150000"
                        >
                        <p v-if="form.errors.amount" class="mt-1 text-sm text-red-600">
                            {{ form.errors.amount }}
                        </p>
                    </div>
                    <div>
                        <label class="label" for="n-category">Категория *</label>
                        <select id="n-category" v-model="form.category_id" required class="input">
                            <option value="" disabled>Выберите</option>
                            <option v-for="category in categories" :key="category.id" :value="category.id">
                                {{ category.name }}
                            </option>
                        </select>
                        <p v-if="form.errors.category_id" class="mt-1 text-sm text-red-600">
                            {{ form.errors.category_id }}
                        </p>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="n-date">Дата сделки *</label>
                        <input id="n-date" v-model="form.deal_date" type="date" required class="input">
                    </div>
                    <div>
                        <label class="label" for="n-source">Источник *</label>
                        <select id="n-source" v-model="form.source" required class="input">
                            <option value="manual">Ручной ввод</option>
                            <option value="qr">QR-код</option>
                            <option value="import">Импорт</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="label" for="n-comment">Комментарий</label>
                    <input id="n-comment" v-model="form.comment" type="text" class="input">
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="btn btn-secondary" @click="createOpen = false">
                        Отмена
                    </button>
                    <button type="submit" class="btn btn-primary" :disabled="form.processing">
                        Создать сделку
                    </button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>
