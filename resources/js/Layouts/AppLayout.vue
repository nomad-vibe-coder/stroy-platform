<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';

/**
 * Общий каркас веб-интерфейса: меню по ролям (матрица прав),
 * flash-сообщения, мобильная адаптация (mobile-first, п. 6.1 ТЗ).
 */
const page = usePage();
const user = computed(() => page.props.auth.user);
const flash = computed(() => page.props.flash);
const errors = computed(() => page.props.errors);

const mobileOpen = ref(false);
const flashVisible = ref(false);

// --- Меню по ролям ---
const crmRoles = ['admin', 'partner', 'partner_manager'];

const isCrm = computed(() => !!user.value && crmRoles.includes(user.value.role));
const isAccountant = computed(() => user.value?.role === 'accountant');

const nav = computed(() => {
    const items = [{ label: 'Дашборд', href: '/dashboard', key: 'dashboard' }];

    if (isCrm.value) {
        items.push(
            { label: 'Клиенты', href: '/clients', key: 'clients' },
            { label: 'Канбан', href: '/kanban', key: 'kanban' },
            { label: 'Сделки', href: '/deals', key: 'deals' },
            { label: 'Задачи', href: '/tasks', key: 'tasks' },
            { label: 'Рассылки', href: '/mailings', key: 'mailings' },
        );
    } else if (isAccountant.value) {
        items.push({ label: 'Сделки', href: '/deals', key: 'deals' });
    }

    return items;
});

function isActive(href) {
    return page.url.split('?')[0] === href
        || (href !== '/dashboard' && page.url.startsWith(href));
}

// --- Flash-сообщения (auto-hide через 4 сек) ---
watch(
    () => [flash.value?.success, flash.value?.error],
    ([success, error]) => {
        if (success || error) {
            flashVisible.value = true;
            setTimeout(() => {
                flashVisible.value = false;
            }, 4000);
        }
    },
    { immediate: true },
);

function logout() {
    router.post('/logout');
}
</script>

<template>
    <div class="min-h-screen bg-gray-100">
        <!-- Мобильная шапка -->
        <header class="sticky top-0 z-40 flex items-center justify-between border-b border-gray-200
                     bg-white px-4 py-3 lg:hidden">
            <button
                type="button"
                class="rounded-md p-2 text-gray-600 hover:bg-gray-100"
                aria-label="Меню"
                @click="mobileOpen = !mobileOpen"
            >
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
            <span class="text-sm font-semibold text-brand-700">CRM платформа</span>
            <Link href="/logout" as="button" method="post" class="text-sm text-gray-500">
                Выход
            </Link>
        </header>

        <!-- Мобильное меню -->
        <nav v-if="mobileOpen" class="border-b border-gray-200 bg-white lg:hidden">
            <Link
                v-for="item in nav"
                :key="item.key"
                :href="item.href"
                class="block border-l-4 px-4 py-3 text-sm"
                :class="isActive(item.href)
                    ? 'border-brand-600 bg-brand-50 font-medium text-brand-700'
                    : 'border-transparent text-gray-600 hover:bg-gray-50'"
                @click="mobileOpen = false"
            >
                {{ item.label }}
            </Link>
        </nav>

        <div class="flex">
            <!-- Боковое меню (десктоп) -->
            <aside class="sticky top-0 hidden h-screen w-60 shrink-0 flex-col border-r border-gray-200
                        bg-white lg:flex">
                <div class="border-b border-gray-200 px-5 py-4">
                    <Link href="/dashboard" class="text-base font-bold text-brand-700">
                        CRM платформа
                    </Link>
                    <p class="mt-0.5 text-xs text-gray-400">Строительство · Этап 2</p>
                </div>

                <nav class="flex-1 overflow-y-auto py-4">
                    <Link
                        v-for="item in nav"
                        :key="item.key"
                        :href="item.href"
                        class="mx-2 mb-1 block rounded-md border-l-4 px-3 py-2.5 text-sm transition-colors"
                        :class="isActive(item.href)
                            ? 'border-brand-600 bg-brand-50 font-medium text-brand-700'
                            : 'border-transparent text-gray-600 hover:bg-gray-50 hover:text-gray-900'"
                    >
                        {{ item.label }}
                    </Link>
                </nav>

                <div class="border-t border-gray-200 px-5 py-4">
                    <p class="truncate text-sm font-medium text-gray-900">{{ user?.name }}</p>
                    <p class="truncate text-xs text-gray-500">{{ user?.role_label }}</p>
                    <button
                        type="button"
                        class="mt-3 text-sm text-red-600 hover:text-red-700"
                        @click="logout"
                    >
                        Выйти
                    </button>
                </div>
            </aside>

            <!-- Основной контент -->
            <main class="min-w-0 flex-1 px-4 py-6 lg:px-8">
                <!-- Flash -->
                <div
                    v-if="flashVisible && (flash?.success || flash?.error)"
                    class="mb-4 rounded-md px-4 py-3 text-sm shadow-sm"
                    :class="flash.success
                        ? 'border border-green-200 bg-green-50 text-green-800'
                        : 'border border-red-200 bg-red-50 text-red-800'"
                >
                    {{ flash.success || flash.error }}
                </div>

                <!-- Ошибки валидации -->
                <div
                    v-if="errors && Object.keys(errors).length"
                    class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"
                >
                    <p v-for="(message, field) in errors" :key="field">
                        {{ message }}
                    </p>
                </div>

                <slot />
            </main>
        </div>
    </div>
</template>
