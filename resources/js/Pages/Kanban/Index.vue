<script setup>
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';

/**
 * Канбан-доска CRM: клиенты по этапам строительства (п. 2, 5.1 ТЗ).
 * HTML5 drag & drop → PATCH /clients/{id}/stage (с историей).
 */
const props = defineProps({
    board: { type: Object, required: true },
});

const draggingId = ref(null);
const overColumn = ref(null);

function onDragStart(event, clientId) {
    draggingId.value = clientId;
    event.dataTransfer.effectAllowed = 'move';
    // Firefox требует установить данные, иначе drag не стартует
    event.dataTransfer.setData('text/plain', String(clientId));
}

function onDragEnd() {
    draggingId.value = null;
    overColumn.value = null;
}

function onDrop(event, stageId) {
    event.preventDefault();

    const clientId = Number(
        draggingId.value ?? event.dataTransfer.getData('text/plain'),
    );

    overColumn.value = null;
    draggingId.value = null;

    if (! clientId) return;

    router.patch(
        `/clients/${clientId}/stage`,
        { stage_id: stageId },
        { preserveScroll: true },
    );
}

const money = (value) =>
    new Intl.NumberFormat('ru-RU', { style: 'currency', currency: 'RUB', maximumFractionDigits: 0 })
        .format(value || 0);
</script>

<template>
    <AppLayout>
        <div class="mb-6">
            <h1 class="text-xl font-semibold text-gray-900">Канбан по этапам</h1>
            <p class="mt-0.5 text-sm text-gray-500">
                Перетащите карточку клиента в нужный этап — история сохранится.
            </p>
        </div>

        <div class="scrollbar-thin -mx-4 flex gap-4 overflow-x-auto px-4 pb-4 lg:-mx-8 lg:px-8">
            <!-- Без этапа -->
            <div
                class="w-72 shrink-0"
                @dragover.prevent="overColumn = 'none'"
                @dragleave="overColumn = null"
                @drop="onDrop($event, null)"
            >
                <div
                    class="rounded-lg border-2 p-3 transition-colors"
                    :class="overColumn === 'none' ? 'kanban-drop-active border-brand-500' : 'border-dashed border-gray-300 bg-gray-50'"
                >
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-gray-500">Без этапа</h2>
                        <span class="rounded-full bg-white px-2 py-0.5 text-xs text-gray-400">
                            {{ board.unstaged?.length || 0 }}
                        </span>
                    </div>

                    <div class="space-y-2">
                        <div
                            v-for="client in board.unstaged"
                            :key="client.id"
                            class="cursor-grab rounded-md border border-gray-200 bg-white p-3 shadow-sm transition hover:border-brand-300 hover:shadow"
                            :class="draggingId === client.id ? 'opacity-50' : ''"
                            draggable="true"
                            @dragstart="onDragStart($event, client.id)"
                            @dragend="onDragEnd"
                        >
                            <a
                                :href="`/clients/${client.id}`"
                                class="block text-sm font-medium text-gray-900 hover:text-brand-600"
                            >
                                {{ client.name }}
                            </a>
                            <p class="mt-0.5 text-xs text-gray-400">
                                {{ client.phone || client.email || 'контактов нет' }}
                            </p>
                        </div>
                        <p v-if="!board.unstaged?.length" class="py-4 text-center text-xs text-gray-400">
                            Перетащите клиента сюда, чтобы убрать этап
                        </p>
                    </div>
                </div>
            </div>

            <!-- Этапы строительства -->
            <div
                v-for="column in board.stages"
                :key="column.stage.id"
                class="w-72 shrink-0"
                @dragover.prevent="overColumn = String(column.stage.id)"
                @dragleave="overColumn = null"
                @drop="onDrop($event, column.stage.id)"
            >
                <div
                    class="rounded-lg border-2 bg-white p-3 transition-colors"
                    :class="overColumn === String(column.stage.id)
                        ? 'kanban-drop-active border-brand-500'
                        : 'border-transparent'"
                >
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-gray-900">
                            {{ column.stage.name }}
                        </h2>
                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-500">
                            {{ column.clients?.length || 0 }}
                        </span>
                    </div>

                    <div class="space-y-2">
                        <div
                            v-for="client in column.clients"
                            :key="client.id"
                            class="cursor-grab rounded-md border border-gray-200 bg-white p-3 shadow-sm transition hover:border-brand-300 hover:shadow"
                            :class="draggingId === client.id ? 'opacity-50' : ''"
                            draggable="true"
                            @dragstart="onDragStart($event, client.id)"
                            @dragend="onDragEnd"
                        >
                            <a
                                :href="`/clients/${client.id}`"
                                class="block text-sm font-medium text-gray-900 hover:text-brand-600"
                            >
                                {{ client.name }}
                            </a>
                            <p class="mt-0.5 text-xs text-gray-400">
                                {{ client.phone || client.email || 'контактов нет' }}
                            </p>
                            <p v-if="client.last_purchase_at" class="mt-1 text-xs text-gray-400">
                                покупка: {{ new Date(client.last_purchase_at).toLocaleDateString('ru-RU') }}
                            </p>
                        </div>
                        <p v-if="!column.clients?.length" class="py-6 text-center text-xs text-gray-400">
                            Нет клиентов
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
