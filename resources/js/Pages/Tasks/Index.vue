<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Modal from '@/Components/Modal.vue';
import Pagination from '@/Components/Pagination.vue';

/**
 * Задачи и напоминания (п. 5.1 ТЗ): создание с привязкой к клиенту,
 * фильтры включая просроченные, смена статуса.
 */
const props = defineProps({
    tasks: { type: Object, required: true },
    clients: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    can: { type: Object, default: () => ({}) },
});

const STATUSES = {
    open: { label: 'Открыта', cls: 'bg-gray-100 text-gray-700' },
    in_progress: { label: 'В работе', cls: 'bg-blue-50 text-blue-700' },
    done: { label: 'Выполнена', cls: 'bg-green-50 text-green-700' },
    cancelled: { label: 'Отменена', cls: 'bg-red-50 text-red-700' },
};

const filters = reactive({
    status: props.filters.status || '',
    overdue: props.filters.overdue ? '1' : '',
    due_before: props.filters.due_before || '',
});

function applyFilters() {
    const query = {};
    Object.entries(filters).forEach(([key, value]) => {
        if (value !== '' && value !== null) query[key] = value;
    });
    router.get('/tasks', query, { preserveState: true, preserveScroll: true, replace: true });
}

function resetFilters() {
    filters.status = '';
    filters.overdue = '';
    filters.due_before = '';
    applyFilters();
}

function changeStatus(task, status) {
    router.patch(`/tasks/${task.id}/status`, { status }, { preserveScroll: true });
}

// --- Новая задача ---
const createOpen = ref(false);
const form = useForm({
    client_id: '',
    title: '',
    description: '',
    due_date: new Date().toISOString().slice(0, 10),
});

function submitCreate() {
    form.post('/tasks', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            form.reset('title', 'description');
        },
    });
}

const date = (value) => (value ? new Date(value).toLocaleDateString('ru-RU') : '—');
</script>

<template>
    <AppLayout>
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-gray-900">Задачи и напоминания</h1>
                <p class="mt-0.5 text-sm text-gray-500">
                    Всего: {{ tasks.total }} · страница {{ tasks.current_page }} из {{ tasks.last_page }}
                </p>
            </div>
            <button v-if="can.create" type="button" class="btn btn-primary" @click="createOpen = true">
                + Новая задача
            </button>
        </div>

        <!-- Фильтры -->
        <div class="card mb-6 p-4">
            <form class="grid grid-cols-1 items-end gap-3 sm:grid-cols-3" @submit.prevent="applyFilters">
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
                    <label class="label" for="f-due">Срок до</label>
                    <input id="f-due" v-model="filters.due_before" type="date" class="input">
                </div>
                <label class="flex h-10 items-center gap-2 text-sm text-gray-700">
                    <input
                        v-model="filters.overdue"
                        type="checkbox"
                        value="1"
                        class="rounded border-gray-300"
                    >
                    Только просроченные
                </label>

                <div class="flex gap-2 sm:col-span-3">
                    <button type="submit" class="btn btn-primary">Применить</button>
                    <button type="button" class="btn btn-secondary" @click="resetFilters">
                        Сбросить
                    </button>
                </div>
            </form>
        </div>

        <!-- Список -->
        <div class="card divide-y divide-gray-100">
            <div
                v-for="task in tasks.data"
                :key="task.id"
                class="flex flex-wrap items-center justify-between gap-3 px-5 py-4"
                :class="task.is_overdue ? 'bg-red-50/40' : ''"
            >
                <div class="min-w-0">
                    <p class="text-sm font-medium text-gray-900">{{ task.title }}</p>
                    <p class="mt-0.5 text-xs text-gray-500">
                        <a
                            v-if="task.client"
                            :href="`/clients/${task.client_id}`"
                            class="text-brand-600 hover:text-brand-700"
                        >
                            {{ task.client.name }}
                        </a>
                        <span v-else>—</span>
                        · срок: {{ date(task.due_date) }}
                        <span v-if="task.is_overdue" class="font-medium text-red-600">
                            · просрочена
                        </span>
                        <span v-if="task.completed_at">
                            · выполнена {{ date(task.completed_at) }}
                        </span>
                        <span v-if="task.assignee"> · {{ task.assignee.name }}</span>
                    </p>
                    <p v-if="task.description" class="mt-1 text-xs text-gray-400">
                        {{ task.description }}
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <span
                        class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium"
                        :class="STATUSES[task.status]?.cls"
                    >
                        {{ task.status_label || STATUSES[task.status]?.label }}
                    </span>

                    <div v-if="can.create" class="flex gap-1">
                        <button
                            v-if="task.status === 'open'"
                            type="button"
                            class="rounded border border-gray-200 px-2 py-1 text-xs text-gray-600 hover:bg-gray-50"
                            @click="changeStatus(task, 'in_progress')"
                        >
                            В работу
                        </button>
                        <button
                            v-if="task.status !== 'done' && task.status !== 'cancelled'"
                            type="button"
                            class="rounded border border-green-200 px-2 py-1 text-xs text-green-700 hover:bg-green-50"
                            @click="changeStatus(task, 'done')"
                        >
                            Выполнена
                        </button>
                        <button
                            v-if="task.status !== 'cancelled'"
                            type="button"
                            class="rounded border border-red-200 px-2 py-1 text-xs text-red-600 hover:bg-red-50"
                            @click="changeStatus(task, 'cancelled')"
                        >
                            Отменить
                        </button>
                        <button
                            v-else
                            type="button"
                            class="rounded border border-gray-200 px-2 py-1 text-xs text-gray-600 hover:bg-gray-50"
                            @click="changeStatus(task, 'open')"
                        >
                            Открыть
                        </button>
                    </div>
                </div>
            </div>

            <p v-if="!tasks.data.length" class="px-5 py-8 text-center text-sm text-gray-400">
                Задач нет. Измените фильтры или создайте задачу.
            </p>
        </div>

        <Pagination :paginator="tasks" />

        <!-- Модалка создания -->
        <Modal :show="createOpen" title="Новая задача" @close="createOpen = false">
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
                <div>
                    <label class="label" for="n-title">Заголовок *</label>
                    <input
                        id="n-title"
                        v-model="form.title"
                        type="text"
                        required
                        class="input"
                        placeholder="Позвонить клиенту"
                    >
                    <p v-if="form.errors.title" class="mt-1 text-sm text-red-600">
                        {{ form.errors.title }}
                    </p>
                </div>
                <div>
                    <label class="label" for="n-desc">Описание</label>
                    <textarea id="n-desc" v-model="form.description" rows="3" class="input" />
                </div>
                <div>
                    <label class="label" for="n-due">Срок выполнения *</label>
                    <input id="n-due" v-model="form.due_date" type="date" required class="input">
                    <p v-if="form.errors.due_date" class="mt-1 text-sm text-red-600">
                        {{ form.errors.due_date }}
                    </p>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" class="btn btn-secondary" @click="createOpen = false">
                        Отмена
                    </button>
                    <button type="submit" class="btn btn-primary" :disabled="form.processing">
                        Создать задачу
                    </button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>
