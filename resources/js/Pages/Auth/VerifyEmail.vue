<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthHeader from '../../Components/AuthHeader.vue';

defineProps({ status: String });
const form = useForm({});
</script>

<template>
    <Head title="Verify your email" />
    <div class="min-h-screen bg-surface">
        <AuthHeader />
        <main class="flex items-center justify-center px-6 py-12">
        <div class="card w-full max-w-md">
            <h1 class="text-3xl font-extrabold">Verify your email</h1>
            <p class="mt-2 text-sm text-muted">We sent a verification link to your email address. Click it to activate your account.</p>
            <p v-if="status === 'verification-link-sent'" role="status" class="mt-4 rounded-lg bg-ok-100 px-4 py-3 text-sm text-ok-700">A new verification link has been sent.</p>
            <form class="mt-6 flex gap-3" @submit.prevent="form.post('/email/verification-notification')"><button class="btn btn-primary" :disabled="form.processing">Resend link</button><Link href="/logout" method="post" as="button" class="btn">Log out</Link></form>
        </div>
    </main>
    </div>
</template>
