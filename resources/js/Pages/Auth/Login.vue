<script setup>
import { Link, useForm } from '@inertiajs/vue3';

/**
 * Вход в веб-интерфейс (сессия, п. 6.1 ТЗ).
 */
const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit() {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
}
</script>

<template>
    <div class="flex min-h-screen items-center justify-center bg-gray-100 px-4 py-10">
        <div class="w-full max-w-md">
            <div class="mb-6 text-center">
                <h1 class="text-2xl font-bold text-brand-700">CRM платформа</h1>
                <p class="mt-1 text-sm text-gray-500">Вход для партнёров, менеджеров и администраторов</p>
            </div>

            <form class="card space-y-4 p-6" @submit.prevent="submit">
                <div>
                    <label for="email" class="label">Email</label>
                    <input
                        id="email"
                        v-model="form.email"
                        type="email"
                        name="email"
                        required
                        autocomplete="username"
                        class="input"
                        placeholder="partner@platform.local"
                    >
                    <p v-if="form.errors.email" class="mt-1 text-sm text-red-600">
                        {{ form.errors.email }}
                    </p>
                </div>

                <div>
                    <label for="password" class="label">Пароль</label>
                    <input
                        id="password"
                        v-model="form.password"
                        type="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        class="input"
                        placeholder="••••••••"
                    >
                    <p v-if="form.errors.password" class="mt-1 text-sm text-red-600">
                        {{ form.errors.password }}
                    </p>
                </div>

                <label class="flex items-center gap-2 text-sm text-gray-600">
                    <input v-model="form.remember" type="checkbox" class="rounded border-gray-300">
                    Запомнить меня
                </label>

                <button type="submit" class="btn btn-primary w-full" :disabled="form.processing">
                    Войти
                </button>

                <p class="text-center text-sm text-gray-500">
                    Нет учётной записи?
                    <Link href="/register" class="font-medium text-brand-600 hover:text-brand-700">
                        Регистрация клиента
                    </Link>
                </p>

                <p class="border-t border-gray-100 pt-3 text-center text-xs text-gray-400">
                    Демо: partner@platform.local / password
                </p>
            </form>
        </div>
    </div>
</template>
