<script setup>
import { Link, useForm, Head } from '@inertiajs/vue3';
import AuthHeader from '../../Components/AuthHeader.vue';

defineProps({ status: String, ssoEnabled: { type: Object, default: () => ({}) } });
const form = useForm({ email: '', password: '', remember: false });
const submit = () => form.post('/login', { onFinish: () => form.reset('password') });
</script>

<template>
    <Head title="Log in" />
    <div class="grid min-h-screen lg:grid-cols-2">
        <div class="hidden flex-col justify-between bg-navy-900 p-12 text-white lg:flex">
            <AuthHeader dark />
            <div>
                <p class="text-5xl font-extrabold leading-tight">One portal for every step of your research.</p>
                <ul class="mt-8 space-y-3 text-white/85"><li>✓ Submit manuscripts and proposals in one place</li><li>✓ Track each review stage as it happens</li><li>✓ Switch between Author, Reviewer and PI roles</li></ul>
            </div>
            <p class="text-sm text-white/70">Office of Research &amp; Development · iACADEMY</p>
        </div>
        <main class="flex items-center justify-center px-6 py-12">
            <div class="w-full max-w-md">
                <h1 class="text-3xl font-extrabold">Log in</h1>
                <p class="mt-1 text-muted">Students, faculty and staff: use your iACADEMY account.</p>
                <p v-if="status" role="status" class="mt-4 rounded-lg bg-ok-100 px-4 py-3 text-sm text-ok-700">{{ status }}</p>
                <div v-if="ssoEnabled.google || ssoEnabled.microsoft" class="mt-6 space-y-3">
                    <a v-if="ssoEnabled.google" href="/auth/google/redirect" class="btn w-full py-3.5">Continue with iACADEMY Google</a>
                    <a v-if="ssoEnabled.microsoft" href="/auth/microsoft/redirect" class="btn w-full py-3.5">Continue with iACADEMY Microsoft</a>
                    <p class="flex items-center gap-3 text-sm text-muted"><span class="h-px flex-1 bg-line"></span>External authors and reviewers<span class="h-px flex-1 bg-line"></span></p>
                </div>
                <form class="mt-6 space-y-5" @submit.prevent="submit">
                    <div><label for="email" class="label">Email</label><input id="email" v-model="form.email" type="email" autocomplete="username" required class="field" :aria-invalid="!!form.errors.email" /><p v-if="form.errors.email" class="err" role="alert">{{ form.errors.email }}</p></div>
                    <div>
                        <div class="flex justify-between"><label for="password" class="label">Password</label><Link href="/forgot-password" class="text-sm font-semibold text-brand-600">Forgot password?</Link></div>
                        <input id="password" v-model="form.password" type="password" autocomplete="current-password" required class="field" :aria-invalid="!!form.errors.password" /><p v-if="form.errors.password" class="err" role="alert">{{ form.errors.password }}</p>
                    </div>
                    <label class="flex items-center gap-2 text-sm"><input v-model="form.remember" type="checkbox" class="h-4 w-4" /> Remember me</label>
                    <button class="btn btn-primary w-full py-3.5" :disabled="form.processing">Log in</button>
                </form>
                <p class="mt-5 text-center text-sm text-muted">No account yet? <Link href="/register" class="font-bold text-brand-600">Register with email</Link></p>
                <p class="mt-6 rounded-lg bg-surface px-4 py-3 text-sm text-muted">Leaving iACADEMY soon? Add a personal backup email in your profile so you keep access to your submissions.</p>
            </div>
        </main>
    </div>
</template>
