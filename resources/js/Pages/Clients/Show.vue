<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Modal from '@/Components/Modal.vue';

/**
 * Карточка клиента (п. 5.1 ТЗ): контакты, этап, история покупок,
 * задачи, смена этапа и ручной ввод сделок.
 */
const props = defineProps({
    client: { type: Object, required: true },
    stages: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
    can: { type: Object, default: () => ({}) },
});

const sourceOptions = [
    { value: 'website', label: 'Сайт' },
    { value: 'qr', label: 'QR-код' },
    { value: 'import', label: 'Импорт' },
    { value: 'manual', label: 'Ручной ввод' },
    { value: 'referral', label: 'Рекомендация' },
];

const DEAL_STATUSES = {
    new: { label: 'Новая', cls: 'bg-gray-100 text-gray-700' },
    confirmed: { label: 'Подтверждена', cls: 'bg-blue-50 text-blue-700' },
    paid: { label: 'Оплачена', cls: 'bg-amber-50 text-amber-700' },
    closed: { label: 'Закрыта', cls: 'bg-green-50 text-green-700' },
    cancelled: { label: 'Отменена', cls: 'bg-red-50 text-red-700' },
};

const TASK_STATUSES = {
    open: { label: 'Открыта', cls: 'bg-gray-100 text-gray-700' },
    in_progress: { label: 'В работе', cls: 'bg-blue-50 text-blue-700' },
    done: { label: 'Выполнена', cls: 'bg-green-50 text-green-700' },
    cancelled: { label: 'Отменена', cls: 'bg-red-50 text-red-700' },
};

const money = (value) =>
    new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'RUB', maximumFractionDigits: 0 })
        .format(value || 0);
const date = (value) => (value ? new Date(value).toLocaleDateString('ru-RU') : '—');
const sourceLabel = (value) => sourceOptions.find((s) => s.value === value)?.label || value || '—';

// --- Смена этапа (канбан) ---
const stageId = ref(props.client.stage?.id ?? '');

function changeStage() {
    router.patch(
        `/clients/${props.client.id}/stage`,
        { stage_id: stageId.value === '' ? null : stageId.value },
        { preserveScroll: true },
    );
}

// --- Редактирование карточки ---
const editOpen = ref(false);
const editForm = useForm({
    name: props.client.name,
    email: props.client.email || '',
    phone: props.client.phone || '',
    source: props.client.source || 'website',
    notes: props.client.notes || '',
});

function submitEdit() {
    editForm.patch(`/clients/${props.client.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false;
        },
    });
}

// --- Новая сделка ---
const dealOpen = ref(false);
const dealForm = useForm({
    client_id: props.client.id,
    amount: '',
    category_id: '',
    deal_date: new Date().toISOString().slice(0, 10),
    source: 'manual',
    comment: '',
});

function submitDeal() {
    dealForm.post('/deals', {
        preserveScroll: true,
        onSuccess: () => {
            dealOpen.value = false;
            dealForm.reset('amount', 'category_id', 'comment');
        },
    });
}

// --- Новая задача ---
const taskOpen = ref(false);
const taskForm = useForm({
    client_id: props.client.id,
    title: '',
    description: '',
    due_date: new Date().toISOString().slice(0, 10),
});

function submitTask() {
    taskForm.post('/tasks', {
        preserveScroll: true,
        onSuccess: () => {
            taskOpen.value = false;
            taskForm.reset('title', 'description');
        },
    });
}

// --- Статусы задач ---
function setTaskStatus(task, status) {
    router.patch(`/tasks/${task.id}/status`, { status }, { preserveScroll: true });
}
</script>

<template>
    <AppLayout>
        <!-- Шапка карточки -->
        <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-xl font-semibold text-gray-900">{{ client.name }}</h1>
                    <span
                        v-if="client.stage"
                        class="inline-flex rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-medium text-brand-700"
                    >
                        {{ client.stage.name }}
                    </span>
                    <span v-else class="text-xs text-gray-400">без этапа</span>
                </div>
                <p class="mt-1 text-sm text-gray-500">
                    {{ client.phone || 'телефон не указан' }} ·
                    {{ client.email || 'email не указан' }} ·
                    источник: {{ sourceLabel(client.source) }}
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <button
                    v-if="can.createDeal"
                    type="button"
                    class="btn btn-secondary"
                    @click="dealOpen = true"
                >
                    + Сделка
                </button>
                <button
                    v-if="can.createTask"
                    type="button"
                    class="btn btn-secondary"
                    @click="taskOpen = true"
                >
                    + Задача
                </button>
                <button
                    v-if="can.update"
                    type="button"
                    class="btn btn-primary"
                    @click="editOpen = true"
                >
                    Редактировать
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            <!-- Левая колонка: контакты + этап + история -->
            <div class="space-y-6">
                <div class="card p-5">
                    <h2 class="text-sm font-semibold text-gray-900">Контакты и назначения</h2>
                    <dl class="mt-3 space-y-2 text-sm">
                        <div class="flex justify-between gap-2">
                            <dt class="text-gray-500">Телефон</dt>
                            <dd class="text-gray-900">{{ client.phone || '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-gray-500">Email</dt>
                            <dd class="break-all text-gray-900">{{ client.email || '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-gray-500">Компания</dt>
                            <dd class="text-gray-900">{{ client.partner?.name || '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-gray-500">Менеджер</dt>
                            <dd class="text-gray-900">{{ client.manager?.name || '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-gray-500">Последняя покупка</dt>
                            <dd class="text-gray-900">{{ date(client.last_purchase_at) }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-gray-500">В карточке с</dt>
                            <dd class="text-gray-900">{{ date(client.created_at) }}</dd>
                        </div>
                    </dl>
                </div>

                <!-- Смена этапа -->
                <div v-if="can.changeStage" class="card p-5">
                    <h2 class="text-sm font-semibold text-gray-900">Этап строительства</h2>
                    <div class="mt-3 flex gap-2">
                        <select v-model="stageId" class="input flex-1">
                            <option value="">Не указан</option>
                            <option v-for="stage in stages" :key="stage.id" :value="stage.id">
                                {{ stage.name }}
                            </option>
                        </select>
                        <button type="button" class="btn btn-primary" @click="changeStage">
                            Сменить
                        </button>
                    </div>
                    <p class="mt-2 text-xs text-gray-400">
                        Смена этапа фиксируется в истории (кто и когда).
                    </p>
                </div>

                <!-- Заметки -->
                <div class="card p-5">
                    <h2 class="text-sm font-semibold text-gray-900">Заметки</h2>
                    <p class="mt-2 whitespace-pre-line text-sm text-gray-600">
                        {{ client.notes || 'Заметок нет.' }}
                    </p>
                </div>

                <!-- История этапов -->
                <div v-if="client.stage_history?.length" class="card p-5">
                    <h2 class="text-sm font-semibold text-gray-900">История этапов</h2>
                    <ol class="mt-3 space-y-3 border-l-2 border-gray-100 pl-4 text-sm">
                        <li v-for="entry in client.stage_history" :key="entry.id">
                            <p class="text-gray-900">
                                {{ entry.from_stage?.name || '—' }}
                                → {{ entry.to_stage?.name || 'без этапа' }}
                            </p>
                            <p class="text-xs text-gray-400">
                                {{ entry.changed_by || '—' }} · {{ date(entry.created_at) }}
                                <span v-if="entry.comment"> · {{ entry.comment }}</span>
                            </p>
                        </li>
                    </ol>
                </div>
            </div>

            <!-- Правая колонка: сделки + задачи -->
            <div class="space-y-6 xl:col-span-2">
                <!-- Сделки -->
                <div class="card overflow-hidden">
                    <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4">
                        <h2 class="text-sm font-semibold text-gray-900">
                            История покупок ({{ client.deals?.length || 0 }})
                        </h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left font-medium text-gray-500">Дата</th>
                                    <th class="px-4 py-3 text-left font-medium text-gray-500">Категория</th>
                                    <th class="px-4 py-3 text-right font-medium text-gray-500">Сумма</th>
                                    <th class="px-4 py-3 text-left font-medium text-gray-500">Статус</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="deal in client.deals" :key="deal.id">
                                    <td class="px-4 py-3 text-gray-700">{{ date(deal.deal_date) }}</td>
                                    <td class="px-4 py-3 text-gray-700">{{ deal.category?.name || '—' }}</td>
                                    <td class="px-4 py-3 text-right font-medium text-gray-900">
                                        {{ money(deal.amount) }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <span
                                            class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium"
                                            :class="DEAL_STATUSES[deal.status]?.cls"
                                        >
                                            {{ DEAL_STATUSES[deal.status]?.label || deal.status }}
                                        </span>
                                    </td>
                                </tr>
                                <tr v-if="!client.deals?.length">
                                    <td colspan="4" class="px-4 py-6 text-center text-gray-400">
                                        Покупок пока нет.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Задачи -->
                <div class="card overflow-hidden">
                    <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4">
                        <h2 class="text-sm font-semibold text-gray-900">
                            Задачи и напоминания ({{ client.tasks?.length || 0 }})
                        </h2>
                    </div>
                    <ul class="divide-y divide-gray-100">
                        <li
                            v-for="task in client.tasks"
                            :key="task.id"
                            class="flex flex-wrap items-center justify-between gap-3 px-5 py-3"
                        >
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-gray-900">{{ task.title }}</p>
                                <p class="text-xs" :class="task.is_overdue ? 'text-red-600' : 'text-gray-400'">
                                    срок: {{ date(task.due_date) }}
                                    <span v-if="task.is_overdue"> · просрочена</span>
                                </p>
                            </div>

                            <div class="flex items-center gap-2">
                                <span
                                    class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium"
                                    :class="TASK_STATUSES[task.status]?.cls"
                                >
                                    {{ TASK_STATUSES[task.status]?.label || task.status }}
                                </span>
                                <div v-if="can.update" class="flex gap-1">
                                    <button
                                        v-if="task.status !== 'in_progress' && task.status !== 'done'"
                                        type="button"
                                        class="rounded border border-gray-200 px-2 py-1 text-xs text-gray-600 hover:bg-gray-50"
                                        @click="setTaskStatus(task, 'in_progress')"
                                    >
                                        В работу
                                    </button>
                                    <button
                                        v-if="task.status !== 'done'"
                                        type="button"
                                        class="rounded border border-green-200 px-2 py-1 text-xs text-green-700 hover:bg-green-50"
                                        @click="setTaskStatus(task, 'done')"
                                    >
                                        Выполнена
                                    </button>
                                    <button
                                        v-if="task.status !== 'cancelled'"
                                        type="button"
                                        class="rounded border border-red-200 px-2 py-1 text-xs text-red-600 hover:bg-red-50"
                                        @click="setTaskStatus(task, 'cancelled')"
                                    >
                                        Отменить
                                    </button>
                                    <button
                                        v-else
                                        type="button"
                                        class="rounded border border-gray-200 px-2 py-1 text-xs text-gray-600 hover:bg-gray-50"
                                        @click="setTaskStatus(task, 'open')"
                                    >
                                        Открыть
                                    </button>
                                </div>
                            </div>
                        </li>
                        <li v-if="!client.tasks?.length" class="px-5 py-6 text-center text-sm text-gray-400">
                            Задач нет.
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Модалка редактирования -->
        <Modal :show="editOpen" title="Редактировать клиента" @close="editOpen = false">
            <form class="space-y-4" @submit.prevent="submitEdit">
                <div>
                    <label class="label" for="e-name">Имя *</label>
                    <input id="e-name" v-model="editForm.name" type="text" required class="input">
                    <p v-if="editForm.errors.name" class="mt-1 text-sm text-red-600">
                        {{ editForm.errors.name }}
                    </p>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="e-email">Email</label>
                        <input id="e-email" v-model="editForm.email" type="email" class="input">
                    </div>
                    <div>
                        <label class="label" for="e-phone">Телефон</label>
                        <input id="e-phone" v-model="editForm.phone" type="tel" class="input">
                    </div>
                </div>
                <div>
                    <label class="label" for="e-source">Источник</label>
                    <select id="e-source" v-model="editForm.source" class="input">
                        <option v-for="option in sourceOptions" :key="option.value" :value="option.value">
                            {{ option.label }}
                        </option>
                    </select>
                </div>
                <div>
                    <label class="label" for="e-notes">Заметки</label>
                    <textarea id="e-notes" v-model="editForm.notes" rows="3" class="input" />
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="btn btn-secondary" @click="editOpen = false">
                        Отмена
                    </button>
                    <button type="submit" class="btn btn-primary" :disabled="editForm.processing">
                        Сохранить
                    </button>
                </div>
            </form>
        </Modal>

        <!-- Модалка сделки -->
        <Modal :show="dealOpen" title="Новая сделка" @close="dealOpen = false">
            <form class="space-y-4" @submit.prevent="submitDeal">
                <div>
                    <label class="label" for="d-amount">Сумма, ₽ *</label>
                    <input
                        id="d-amount"
                        v-model="dealForm.amount"
                        type="number"
                        min="0.01"
                        step="0.01"
                        required
                        class="input"
                        placeholder="150000"
                    >
                    <p v-if="dealForm.errors.amount" class="mt-1 text-sm text-red-600">
                        {{ dealForm.errors.amount }}
                    </p>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="d-category">Категория *</label>
                        <select id="d-category" v-model="dealForm.category_id" required class="input">
                            <option value="" disabled>Выберите</option>
                            <option v-for="category in categories" :key="category.id" :value="category.id">
                                {{ category.name }}
                            </option>
                        </select>
                        <p v-if="dealForm.errors.category_id" class="mt-1 text-sm text-red-600">
                            {{ dealForm.errors.category_id }}
                        </p>
                    </div>
                    <div>
                        <label class="label" for="d-date">Дата сделки *</label>
                        <input id="d-date" v-model="dealForm.deal_date" type="date" required class="input">
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="d-source">Источник *</label>
                        <select id="d-source" v-model="dealForm.source" required class="input">
                            <option value="manual">Ручной ввод</option>
                            <option value="qr">QR-код</option>
                            <option value="import">Импорт</option>
                        </select>
                    </div>
                    <div>
                        <label class="label" for="d-comment">Комментарий</label>
                        <input id="d-comment" v-model="dealForm.comment" type="text" class="input">
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="btn btn-secondary" @click="dealOpen = false">
                        Отмена
                    </button>
                    <button type="submit" class="btn btn-primary" :disabled="dealForm.processing">
                        Создать сделку
                    </button>
                </div>
            </form>
        </Modal>

        <!-- Модалка задачи -->
        <Modal :show="taskOpen" title="Новая задача" @close="taskOpen = false">
            <form class="space-y-4" @submit.prevent="submitTask">
                <div>
                    <label class="label" for="t-title">Заголовок *</label>
                    <input
                        id="t-title"
                        v-model="taskForm.title"
                        type="text"
                        required
                        class="input"
                        placeholder="Позвонить клиенту"
                    >
                    <p v-if="taskForm.errors.title" class="mt-1 text-sm text-red-600">
                        {{ taskForm.errors.title }}
                    </p>
                </div>
                <div>
                    <label class="label" for="t-desc">Описание</label>
                    <textarea id="t-desc" v-model="taskForm.description" rows="3" class="input" />
                </div>
                <div>
                    <label class="label" for="t-due">Срок выполнения *</label>
                    <input id="t-due" v-model="taskForm.due_date" type="date" required class="input">
                    <p v-if="taskForm.errors.due_date" class="mt-1 text-sm text-red-600">
                        {{ taskForm.errors.due_date }}
                    </p>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="btn btn-secondary" @click="taskOpen = false">
                        Отмена
                    </button>
                    <button type="submit" class="btn btn-primary" :disabled="taskForm.processing">
                        Создать задачу
                    </button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>
