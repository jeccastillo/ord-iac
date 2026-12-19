<script setup>
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const path = computed(() => page.url.split('?')[0]);
const open = ref(false);
const nav = [
    { label: 'About Us', href: '/pages/about-us' },
    { label: 'Research Activities', href: '/pages/research-activities' },
    { label: 'Research & Publications', href: '/archive' },
    { label: 'Book of Abstracts', href: '/book-of-abstracts' },
    { label: 'Article Submission', href: '/pages/article-submission' },
    { label: 'Project Submission', href: '/pages/project-submission' },
];
const active = (h) => path.value === h || (h === '/archive' && path.value.startsWith('/articles'));
</script>

<template>
    <div class="flex min-h-screen flex-col">
        <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-2 focus:top-2 focus:z-50 focus:rounded focus:bg-white focus:px-3 focus:py-2">Skip to content</a>
        <div class="bg-navy-900 text-sm text-white/90">
            <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-2.5 sm:px-6">
                <span>iACADEMY · Office of Research &amp; Development</span>
                <Link v-if="user" href="/dashboard" class="font-semibold text-white">Go to portal</Link>
                <Link v-else href="/login" class="font-semibold text-white">Log in</Link>
            </div>
        </div>
        <header class="border-b border-line bg-white">
            <div class="mx-auto flex max-w-6xl items-center gap-6 px-4 py-4 sm:px-6">
                <Link href="/" class="flex shrink-0 items-center gap-3 whitespace-nowrap" aria-label="ORD home">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-600 text-sm font-extrabold text-white">ORD</span>
                    <span class="leading-tight"><span class="block text-sm font-bold">Research &amp; Development</span><span class="block text-xs text-muted">iACADEMY</span></span>
                </Link>
                <nav aria-label="Main" class="hidden flex-1 items-center gap-5 whitespace-nowrap text-sm font-semibold lg:flex">
                    <Link v-for="n in nav" :key="n.href" :href="n.href" :class="active(n.href) ? 'text-brand-600' : 'text-ink hover:text-brand-600'" :aria-current="active(n.href) ? 'page' : undefined">{{ n.label }}</Link>
                </nav>
                <Link href="/author/manuscripts/create" class="btn btn-primary ml-auto hidden sm:inline-flex lg:ml-0">Submit research</Link>
                <button type="button" class="btn ml-auto sm:ml-0 lg:hidden" :aria-expanded="open" aria-controls="mobile-nav" @click="open = !open">Menu</button>
            </div>
            <nav v-show="open" id="mobile-nav" aria-label="Main mobile" class="flex flex-col gap-1 border-t border-line px-4 py-3 text-sm font-semibold lg:hidden">
                <Link v-for="n in nav" :key="n.href" :href="n.href" class="rounded px-2 py-2.5 hover:bg-surface">{{ n.label }}</Link>
                <Link href="/author/manuscripts/create" class="btn btn-primary mt-2">Submit research</Link>
            </nav>
        </header>
        <main id="main" class="flex-1"><slot /></main>
        <footer class="bg-navy-900 text-white">
            <div class="mx-auto grid max-w-6xl gap-8 px-4 py-12 sm:px-6 md:grid-cols-4">
                <div><p class="font-bold">Office of Research &amp; Development</p><p class="mt-2 text-sm text-white/75">iACADEMY Nexus, 7434 Yakal St., Makati City</p></div>
                <div><p class="font-bold">About</p><ul class="mt-3 space-y-2 text-sm text-white/75"><li><Link href="/pages/about-us">Office info</Link></li><li><Link href="/pages/vision-mission">Vision &amp; mission</Link></li><li><Link href="/pages/our-team">Our team</Link></li><li><Link href="/pages/research-playbook">Research playbook</Link></li></ul></div>
                <div><p class="font-bold">Publications</p><ul class="mt-3 space-y-2 text-sm text-white/75"><li><Link href="/archive">Archive</Link></li><li><Link href="/pages/journal-access">Journal access</Link></li><li><Link href="/pages/book-of-abstracts">Book of Abstracts</Link></li></ul></div>
                <div><p class="font-bold">Submit</p><ul class="mt-3 space-y-2 text-sm text-white/75"><li><Link href="/pages/article-submission">Guidelines for authors</Link></li><li><Link href="/author/manuscripts/create">Article submission</Link></li><li><Link href="/pages/project-submission">Project submission</Link></li></ul></div>
            </div>
        </footer>
    </div>
</template>
