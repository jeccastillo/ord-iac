<script setup>
import { Link, useForm, Head } from '@inertiajs/vue3';
import AuthHeader from '../../Components/AuthHeader.vue';

const form = useForm({ name: '', email: '', backup_email: '', password: '', password_confirmation: '' });
const submit = () => form.post('/register', { onFinish: () => form.reset('password', 'password_confirmation') });
const fields = [
    ['name', 'Full name', 'text', 'name'], ['email', 'Email', 'email', 'email'],
    ['backup_email', 'Personal backup email (optional)', 'email', 'off'],
    ['password', 'Password', 'password', 'new-password'], ['password_confirmation', 'Confirm password', 'password', 'new-password'],
];
</script>

<template>
    <Head title="Register" />
    <div class="min-h-screen bg-surface">
        <AuthHeader />
        <main class="flex items-center justify-center px-6 py-12">
        <div class="card w-full max-w-md">
            <Link href="/" class="text-sm font-semibold text-brand-600">← ORD home</Link>
            <h1 class="mt-3 text-3xl font-extrabold">Create an account</h1>
            <p class="mt-1 text-sm text-muted">For external authors and reviewers. iACADEMY users can <Link href="/login" class="font-bold text-brand-600">log in with SSO</Link>. We'll email you to verify your address.</p>
            <form class="mt-6 space-y-4" @submit.prevent="submit">
                <div v-for="[k, l, t, ac] in fields" :key="k">
                    <label :for="k" class="label">{{ l }}</label>
                    <input :id="k" v-model="form[k]" :type="t" :autocomplete="ac" :required="k !== 'backup_email'" class="field" :aria-invalid="!!form.errors[k]" />
                    <p v-if="form.errors[k]" class="err" role="alert">{{ form.errors[k] }}</p>
                </div>
                <button class="btn btn-primary w-full py-3" :disabled="form.processing">Register</button>
            </form>
            <p class="mt-5 text-center text-sm text-muted">Already registered? <Link href="/login" class="font-bold text-brand-600">Log in</Link></p>
        </div>
    </main>
    </div>
</template>
