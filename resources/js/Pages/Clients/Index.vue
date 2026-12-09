<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Modal from '@/Components/Modal.vue';
import Pagination from '@/Components/Pagination.vue';

/**
 * Клиенты CRM: фильтры (этап, дата последней покупки, сумма,
 * источник) + поиск (п. 5.1 ТЗ), создание карточки.
 */
const props = defineProps({
    clients: { type: Object, required: true },
    stages: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    can: { type: Object, default: () => ({}) },
});

const sourceOptions = [
    { value: 'website', label: 'Сайт' },
    { value: 'qr', label: 'QR-код' },
    { value: 'import', label: 'Импорт' },
    { value: 'manual', label: 'Ручной ввод' },
    { value: 'referral', label: 'Рекомендация' },
];

const filters = reactive({
    q: props.filters.q || '',
    stage_id: props.filters.stage_id || '',
    purchased_since: props.filters.purchased_since || '',
    min_amount: props.filters.min_amount || '',
    source: props.filters.source || '',
});

function applyFilters() {
    const query = {};
    Object.entries(filters).forEach(([key, value]) => {
        if (value !== '' && value !== null) query[key] = value;
    });
    router.get('/clients', query, { preserveState: true, preserveScroll: true, replace: true });
}

function resetFilters() {
    Object.keys(filters).forEach((key) => {
        filters[key] = '';
    });
    applyFilters();
}

// --- Создание клиента ---
const createOpen = ref(false);
const form = useForm({
    name: '',
    email: '',
    phone: '',
    stage_id: '',
    source: 'website',
    notes: '',
});

function submitCreate() {
    form.post('/clients', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            form.reset();
        },
    });
}

const stageName = (id) => props.stages.find((s) => s.id === Number(id))?.name || '—';
const sourceLabel = (value) => sourceOptions.find((s) => s.value === value)?.label || value || '—';

const date = (value) => (value ? new Date(value).toLocaleDateString('ru-RU') : '—');
</script>

<template>
    <AppLayout>
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-gray-900">Клиенты</h1>
                <p class="mt-0.5 text-sm text-gray-500">
                    Всего: {{ clients.total }} · страница {{ clients.current_page }} из {{ clients.last_page }}
                </p>
            </div>
            <button v-if="can.create" type="button" class="btn btn-primary" @click="createOpen = true">
                + Новый клиент
            </button>
        </div>

        <!-- Фильтры (п. 5.1 ТЗ) -->
        <div class="card mb-6 p-4">
            <form class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-5" @submit.prevent="applyFilters">
                <div>
                    <label class="label" for="f-q">Поиск</label>
                    <input
                        id="f-q"
                        v-model="filters.q"
                        type="search"
                        class="input"
                        placeholder="Имя, телефон, email"
                    >
                </div>
                <div>
                    <label class="label" for="f-stage">Этап строительства</label>
                    <select id="f-stage" v-model="filters.stage_id" class="input">
                        <option value="">Все этапы</option>
                        <option v-for="stage in stages" :key="stage.id" :value="stage.id">
                            {{ stage.name }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="label" for="f-since">Последняя покупка с</label>
                    <input id="f-since" v-model="filters.purchased_since" type="date" class="input">
                </div>
                <div>
                    <label class="label" for="f-amount">Сумма покупок от, ₽</label>
                    <input
                        id="f-amount"
                        v-model="filters.min_amount"
                        type="number"
                        min="0"
                        step="1000"
                        class="input"
                        placeholder="0"
                    >
                </div>
                <div>
                    <label class="label" for="f-source">Источник</label>
                    <select id="f-source" v-model="filters.source" class="input">
                        <option value="">Все источники</option>
                        <option v-for="option in sourceOptions" :key="option.value" :value="option.value">
                            {{ option.label }}
                        </option>
                    </select>
                </div>

                <div class="flex gap-2 sm:col-span-2 xl:col-span-5">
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
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Клиент</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Контакты</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Этап</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Источник</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Последняя покупка</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr
                        v-for="client in clients.data"
                        :key="client.id"
                        class="cursor-pointer hover:bg-gray-50"
                        @click="$inertia.visit(`/clients/${client.id}`)"
                    >
                        <td class="px-4 py-3">
                            <a
                                :href="`/clients/${client.id}`"
                                class="font-medium text-gray-900 hover:text-brand-600"
                                @click.stop
                            >
                                {{ client.name }}
                            </a>
                            <p v-if="client.partner" class="text-xs text-gray-400">
                                {{ client.partner.name }}
                            </p>
                        </td>
                        <td class="px-4 py-3 text-gray-600">
                            <p>{{ client.phone || '—' }}</p>
                            <p class="text-xs text-gray-400">{{ client.email || '' }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <span
                                v-if="client.stage"
                                class="inline-flex rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-medium text-brand-700"
                            >
                                {{ client.stage.name }}
                            </span>
                            <span v-else class="text-xs text-gray-400">без этапа</span>
                        </td>
                        <td class="px-4 py-3 text-gray-600">{{ sourceLabel(client.source) }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ date(client.last_purchase_at) }}</td>
                    </tr>
                    <tr v-if="!clients.data.length">
                        <td colspan="5" class="px-4 py-8 text-center text-gray-400">
                            Клиенты не найдены. Измените фильтры или создайте карточку.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination :paginator="clients" />

        <!-- Модалка создания -->
        <Modal :show="createOpen" title="Новый клиент" @close="createOpen = false">
            <form class="space-y-4" @submit.prevent="submitCreate">
                <div>
                    <label class="label" for="c-name">Имя *</label>
                    <input id="c-name" v-model="form.name" type="text" required class="input">
                    <p v-if="form.errors.name" class="mt-1 text-sm text-red-600">
                        {{ form.errors.name }}
                    </p>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="c-email">Email</label>
                        <input id="c-email" v-model="form.email" type="email" class="input">
                        <p v-if="form.errors.email" class="mt-1 text-sm text-red-600">
                            {{ form.errors.email }}
                        </p>
                    </div>
                    <div>
                        <label class="label" for="c-phone">Телефон</label>
                        <input id="c-phone" v-model="form.phone" type="tel" class="input">
                        <p v-if="form.errors.phone" class="mt-1 text-sm text-red-600">
                            {{ form.errors.phone }}
                        </p>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="c-stage">Этап</label>
                        <select id="c-stage" v-model="form.stage_id" class="input">
                            <option value="">Не указан</option>
                            <option v-for="stage in stages" :key="stage.id" :value="stage.id">
                                {{ stage.name }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="label" for="c-source">Источник</label>
                        <select id="c-source" v-model="form.source" class="input">
                            <option v-for="option in sourceOptions" :key="option.value" :value="option.value">
                                {{ option.label }}
                            </option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="label" for="c-notes">Заметки</label>
                    <textarea id="c-notes" v-model="form.notes" rows="3" class="input" />
                </div>

                <div class="flex justify-end gap-2">
                    <button type="button" class="btn btn-secondary" @click="createOpen = false">
                        Отмена
                    </button>
                    <button type="submit" class="btn btn-primary" :disabled="form.processing">
                        Создать
                    </button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>
