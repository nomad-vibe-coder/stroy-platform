<script setup>
import { router } from '@inertiajs/vue3';

/**
 * Постраничная навигация Laravel-пагинатора.
 */
const props = defineProps({
    paginator: { type: Object, required: true },
});

function goTo(url) {
    if (! url) return;
    router.get(url, {}, { preserveState: true, preserveScroll: true });
}
</script>

<template>
    <nav
        v-if="paginator && paginator.last_page > 1"
        class="mt-4 flex flex-wrap items-center justify-between gap-2"
        aria-label="Постраничная навигация"
    >
        <p class="text-sm text-gray-500">
            Страница {{ paginator.current_page }} из {{ paginator.last_page }}
            · всего: {{ paginator.total }}
        </p>

        <div class="flex gap-1">
            <button
                v-for="(link, index) in paginator.links"
                :key="index"
                type="button"
                class="min-w-[36px] rounded-md border px-3 py-1.5 text-sm"
                :class="link.active
                    ? 'border-brand-600 bg-brand-600 text-white'
                    : link.url
                        ? 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50'
                        : 'border-gray-200 bg-gray-50 text-gray-300'"
                :disabled="!link.url"
                v-html="link.label"
                @click="goTo(link.url)"
            />
        </div>
    </nav>
</template>
