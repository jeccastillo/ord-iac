<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthHeader from '../../Components/AuthHeader.vue';

const props = defineProps({ token: { type: String, required: true }, email: String });
const form = useForm({ token: props.token, email: props.email ?? '', password: '', password_confirmation: '' });
const submit = () => form.post('/reset-password', { onFinish: () => form.reset('password', 'password_confirmation') });
</script>

<template>
    <Head title="Reset password" />
    <div class="min-h-screen bg-surface">
        <AuthHeader />
        <main class="flex items-center justify-center px-6 py-12">
        <div class="card w-full max-w-md">
            <h1 class="text-3xl font-extrabold">Choose a new password</h1>
            <form class="mt-6 space-y-4" @submit.prevent="submit">
                <div><label for="email" class="label">Email</label><input id="email" v-model="form.email" type="email" autocomplete="username" required class="field" :aria-invalid="!!form.errors.email" /><p v-if="form.errors.email" class="err" role="alert">{{ form.errors.email }}</p></div>
                <div><label for="password" class="label">New password</label><input id="password" v-model="form.password" type="password" autocomplete="new-password" required class="field" :aria-invalid="!!form.errors.password" /><p v-if="form.errors.password" class="err" role="alert">{{ form.errors.password }}</p></div>
                <div><label for="pc" class="label">Confirm password</label><input id="pc" v-model="form.password_confirmation" type="password" autocomplete="new-password" required class="field" /></div>
                <p v-if="form.errors.token" class="err" role="alert">{{ form.errors.token }}</p>
                <button class="btn btn-primary w-full py-3" :disabled="form.processing">Reset password</button>
            </form>
        </div>
    </main>
    </div>
</template>
