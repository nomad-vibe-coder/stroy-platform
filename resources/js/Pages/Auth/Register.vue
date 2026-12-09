<script setup>
import { Link, useForm } from '@inertiajs/vue3';

/**
 * Регистрация клиента: пользователь + карточка в CRM (п. 5.2 ТЗ).
 */
const form = useForm({
    name: '',
    email: '',
    phone: '',
    password: '',
    password_confirmation: '',
});

function submit() {
    form.post('/register');
}
</script>

<template>
    <div class="flex min-h-screen items-center justify-center bg-gray-100 px-4 py-10">
        <div class="w-full max-w-md">
            <div class="mb-6 text-center">
                <h1 class="text-2xl font-bold text-brand-700">CRM платформа</h1>
                <p class="mt-1 text-sm text-gray-500">Регистрация в личном кабинете клиента</p>
            </div>

            <form class="card space-y-4 p-6" @submit.prevent="submit">
                <div>
                    <label for="name" class="label">Имя и фамилия</label>
                    <input
                        id="name"
                        v-model="form.name"
                        type="text"
                        name="name"
                        required
                        class="input"
                        placeholder="Иванов Иван"
                    >
                    <p v-if="form.errors.name" class="mt-1 text-sm text-red-600">
                        {{ form.errors.name }}
                    </p>
                </div>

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
                        placeholder="you@example.com"
                    >
                    <p v-if="form.errors.email" class="mt-1 text-sm text-red-600">
                        {{ form.errors.email }}
                    </p>
                </div>

                <div>
                    <label for="phone" class="label">Телефон</label>
                    <input
                        id="phone"
                        v-model="form.phone"
                        type="tel"
                        name="phone"
                        class="input"
                        placeholder="+7 (999) 123-45-67"
                    >
                    <p v-if="form.errors.phone" class="mt-1 text-sm text-red-600">
                        {{ form.errors.phone }}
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
                        autocomplete="new-password"
                        class="input"
                    >
                    <p v-if="form.errors.password" class="mt-1 text-sm text-red-600">
                        {{ form.errors.password }}
                    </p>
                </div>

                <div>
                    <label for="password_confirmation" class="label">Повторите пароль</label>
                    <input
                        id="password_confirmation"
                        v-model="form.password_confirmation"
                        type="password"
                        name="password_confirmation"
                        required
                        autocomplete="new-password"
                        class="input"
                    >
                </div>

                <button type="submit" class="btn btn-primary w-full" :disabled="form.processing">
                    Зарегистрироваться
                </button>

                <p class="text-center text-sm text-gray-500">
                    Уже есть аккаунт?
                    <Link href="/login" class="font-medium text-brand-600 hover:text-brand-700">
                        Войти
                    </Link>
                </p>
            </form>
        </div>
    </div>
</template>
