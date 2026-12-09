<script setup>
import { onMounted, onUnmounted, watch } from 'vue';

/**
 * Модальное окно: закрытие по Escape и клику по фону.
 */
const props = defineProps({
    show: { type: Boolean, required: true },
    title: { type: String, default: '' },
    wide: { type: Boolean, default: false },
});

const emit = defineEmits(['close']);

function onKeydown(event) {
    if (event.key === 'Escape' && props.show) {
        emit('close');
    }
}

onMounted(() => document.addEventListener('keydown', onKeydown));
onUnmounted(() => document.removeEventListener('keydown', onKeydown));

watch(
    () => props.show,
    (visible) => {
        document.body.style.overflow = visible ? 'hidden' : '';
    },
);
</script>

<template>
    <Teleport to="body">
        <div
            v-if="show"
            class="fixed inset-0 z-50 flex items-end justify-center bg-black/40 p-0 sm:items-center sm:p-4"
            @click.self="emit('close')"
        >
            <div
                class="max-h-[92vh] w-full overflow-y-auto rounded-t-xl bg-white shadow-xl sm:rounded-xl"
                :class="wide ? 'sm:max-w-3xl' : 'sm:max-w-lg'"
                role="dialog"
                aria-modal="true"
            >
                <div class="sticky top-0 flex items-center justify-between border-b border-gray-200 bg-white px-5 py-4">
                    <h3 class="text-base font-semibold text-gray-900">{{ title }}</h3>
                    <button
                        type="button"
                        class="rounded-md p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                        aria-label="Закрыть"
                        @click="emit('close')"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="px-5 py-4">
                    <slot />
                </div>
            </div>
        </div>
    </Teleport>
</template>
