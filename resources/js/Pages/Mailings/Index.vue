<script setup>
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import Modal from '@/Components/Modal.vue';
import Pagination from '@/Components/Pagination.vue';

/**
 * E-mail-рассылки (п. 5.1 → 5.5 ТЗ): отправка через очередь,
 * статусы queued/sending/sent/failed, фильтры получателей.
 */
const props = defineProps({
    mailings: { type: Object, required: true },
    stages: { type: Array, default: () => [] },
    isAdmin: { type: Boolean, default: false },
    can: { type: Object, default: () => ({}) },
});

const STATUSES = {
    queued: { label: 'В очереди', cls: 'bg-gray-100 text-gray-700' },
    sending: { label: 'Отправляется', cls: 'bg-blue-50 text-blue-700' },
    sent: { label: 'Отправлена', cls: 'bg-green-50 text-green-700' },
    failed: { label: 'Ошибка', cls: 'bg-red-50 text-red-700' },
};

const sourceOptions = [
    { value: 'website', label: 'Сайт' },
    { value: 'qr', label: 'QR-код' },
    { value: 'import', label: 'Импорт' },
    { value: 'manual', label: 'Ручной ввод' },
    { value: 'referral', label: 'Рекомендация' },
];

// --- Новая рассылка ---
const createOpen = ref(false);
const form = useForm({
    title: '',
    subject: '',
    body: '',
    scope: 'my',
    stage_id: '',
    source: '',
});

function submitCreate() {
    form.post('/mailings', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            form.reset();
        },
    });
}

const dateTime = (value) =>
    value ? new Date(value).toLocaleString('ru-RU', { dateStyle: 'short', timeStyle: 'short' }) : '—';
</script>

<template>
    <AppLayout>
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-semibold text-gray-900">E-mail-рассылки</h1>
                <p class="mt-0.5 text-sm text-gray-500">
                    Отправка идёт через очередь: письма можно посмотреть
                    в почтовом клиенте mailpit (http://localhost:8025).
                </p>
            </div>
            <button v-if="can.create" type="button" class="btn btn-primary" @click="createOpen = true">
                + Новая рассылка
            </button>
        </div>

        <!-- История -->
        <div class="card overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Рассылка</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Получатели</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Статус</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Отправлена</th>
                        <th class="px-4 py-3 text-left font-medium text-gray-500">Создана</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr v-for="mailing in mailings.data" :key="mailing.id" class="hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <p class="font-medium text-gray-900">{{ mailing.title }}</p>
                            <p class="text-xs text-gray-500">
                                Тема: {{ mailing.subject }}
                                <span v-if="mailing.creator"> · {{ mailing.creator.name }}</span>
                            </p>
                            <p
                                v-if="mailing.filter && Object.keys(mailing.filter).length"
                                class="mt-0.5 text-xs text-gray-400"
                            >
                                Фильтр:
                                <template v-for="(value, key) in mailing.filter" :key="key">
                                    {{ key }}={{ value }}
                                </template>
                            </p>
                        </td>
                        <td class="px-4 py-3 text-gray-600">
                            <template v-if="mailing.total_recipients">
                                {{ mailing.sent_count }} / {{ mailing.total_recipients }}
                                <span
                                    v-if="mailing.failed_count"
                                    class="text-red-600"
                                >
                                    · ошибок: {{ mailing.failed_count }}
                                </span>
                            </template>
                            <span v-else class="text-gray-400">—</span>
                        </td>
                        <td class="px-4 py-3">
                            <span
                                class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium"
                                :class="STATUSES[mailing.status]?.cls"
                            >
                                {{ mailing.status_label || STATUSES[mailing.status]?.label }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-gray-600">{{ dateTime(mailing.sent_at) }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ dateTime(mailing.created_at) }}</td>
                    </tr>
                    <tr v-if="!mailings.data.length">
                        <td colspan="5" class="px-4 py-8 text-center text-gray-400">
                            Рассылок пока нет.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination :paginator="mailings" />

        <!-- Модалка создания -->
        <Modal :show="createOpen" title="Новая рассылка" wide @close="createOpen = false">
            <form class="space-y-4" @submit.prevent="submitCreate">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="m-title">Название *</label>
                        <input
                            id="m-title"
                            v-model="form.title"
                            type="text"
                            required
                            class="input"
                            placeholder="Акция на фундамент"
                        >
                        <p v-if="form.errors.title" class="mt-1 text-sm text-red-600">
                            {{ form.errors.title }}
                        </p>
                    </div>
                    <div>
                        <label class="label" for="m-subject">Тема письма *</label>
                        <input
                            id="m-subject"
                            v-model="form.subject"
                            type="text"
                            required
                            class="input"
                            placeholder="Скидка 10% на октябрь"
                        >
                        <p v-if="form.errors.subject" class="mt-1 text-sm text-red-600">
                            {{ form.errors.subject }}
                        </p>
                    </div>
                </div>

                <div>
                    <label class="label" for="m-body">Текст письма *</label>
                    <textarea
                        id="m-body"
                        v-model="form.body"
                        rows="6"
                        required
                        class="input"
                        placeholder="Здравствуйте! Рассказываем о новой акции…"
                    />
                    <p v-if="form.errors.body" class="mt-1 text-sm text-red-600">
                        {{ form.errors.body }}
                    </p>
                    <p class="mt-1 text-xs text-gray-400">
                        Переносы строк сохраняются. Имя клиента подставляется автоматически.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label class="label" for="m-scope">Получатели</label>
                        <select id="m-scope" v-model="form.scope" class="input">
                            <option value="my">Мои клиенты</option>
                            <option v-if="isAdmin" value="all">Все клиенты</option>
                        </select>
                        <p v-if="form.errors.scope" class="mt-1 text-sm text-red-600">
                            {{ form.errors.scope }}
                        </p>
                    </div>
                    <div>
                        <label class="label" for="m-stage">Этап (фильтр)</label>
                        <select id="m-stage" v-model="form.stage_id" class="input">
                            <option value="">Все этапы</option>
                            <option v-for="stage in stages" :key="stage.id" :value="stage.id">
                                {{ stage.name }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="label" for="m-source">Источник (фильтр)</label>
                        <select id="m-source" v-model="form.source" class="input">
                            <option value="">Все источники</option>
                            <option v-for="option in sourceOptions" :key="option.value" :value="option.value">
                                {{ option.label }}
                            </option>
                        </select>
                    </div>
                </div>

                <div class="flex justify-end gap-2 border-t border-gray-100 pt-4">
                    <button type="button" class="btn btn-secondary" @click="createOpen = false">
                        Отмена
                    </button>
                    <button type="submit" class="btn btn-primary" :disabled="form.processing">
                        Поставить в очередь
                    </button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>
