<script setup>
import { Link } from '@inertiajs/vue3';
// Header + nav landmarks for the standalone auth pages. dark: logo text for the navy login panel.
defineProps({ dark: Boolean });
</script>

<template>
    <header class="flex flex-wrap items-center justify-between gap-4" :class="dark ? '' : 'mx-auto w-full max-w-5xl px-6 pt-6'">
        <Link href="/" class="flex items-center gap-3" :class="dark ? 'text-white' : 'text-ink'" aria-label="ORD home">
            <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-brand-600 text-sm font-extrabold text-white">ORD</span>
            <span class="text-sm font-bold leading-tight">Research &amp; Development<span class="block text-xs font-normal" :class="dark ? 'text-white/80' : 'text-muted'">iACADEMY</span></span>
        </Link>
        <nav aria-label="Account" class="flex gap-5 text-sm font-semibold" :class="dark ? 'text-white' : 'text-ink'">
            <Link href="/">Home</Link><Link href="/login">Log in</Link><Link href="/register">Register</Link>
        </nav>
    </header>
</template>
