<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthHeader from '../../Components/AuthHeader.vue';

defineProps({ status: String });
const form = useForm({ email: '' });
</script>

<template>
    <Head title="Forgot password" />
    <div class="min-h-screen bg-surface">
        <AuthHeader />
        <main class="flex items-center justify-center px-6 py-12">
        <div class="card w-full max-w-md">
            <Link href="/login" class="text-sm font-semibold text-brand-600">← Back to log in</Link>
            <h1 class="mt-3 text-3xl font-extrabold">Forgot your password?</h1>
            <p class="mt-1 text-sm text-muted">Enter your email and we'll send you a link to choose a new one.</p>
            <p v-if="status" role="status" class="mt-4 rounded-lg bg-ok-100 px-4 py-3 text-sm text-ok-700">{{ status }}</p>
            <form class="mt-6 space-y-4" @submit.prevent="form.post('/forgot-password')">
                <div><label for="email" class="label">Email</label><input id="email" v-model="form.email" type="email" autocomplete="email" required class="field" :aria-invalid="!!form.errors.email" /><p v-if="form.errors.email" class="err" role="alert">{{ form.errors.email }}</p></div>
                <button class="btn btn-primary w-full py-3" :disabled="form.processing">Email reset link</button>
            </form>
        </div>
    </main>
    </div>
</template>
