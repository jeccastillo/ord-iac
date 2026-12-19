<script setup>
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import NavIcon from '../Components/NavIcon.vue';

const page = usePage();
const auth = computed(() => page.props.auth ?? {});
const role = computed(() => auth.value.activeRole);
const unread = computed(() => page.props.unreadNotifications ?? 0);
const flash = computed(() => page.props.flash ?? {});
const path = computed(() => page.url.split('?')[0]);

const roleLabels = { author: 'Author', eic: 'Editor-in-Chief', reviewer: 'Reviewer', language_editor: 'Language editor', pi: 'Principal Investigator', research_admin: 'Research Office Admin', evaluator_technical: 'Technical evaluator', evaluator_ethics: 'Ethics evaluator', director: 'Research Director' };
const label = (r) => roleLabels[r] ?? r;
const notif = { label: 'Notifications', href: '/notifications', icon: 'bell' };
const navByRole = {
    author: [{ label: 'Dashboard', href: '/author', icon: 'home' }, { label: 'New submission', href: '/author/manuscripts/create', icon: 'plus' }],
    eic: [{ label: 'Desk review queue', href: '/eic', icon: 'inbox' }, { label: 'Copyediting', href: '/eic/copyediting', icon: 'file' }],
    language_editor: [{ label: 'Copyediting', href: '/copyeditor', icon: 'file' }],
    reviewer: [{ label: 'Dashboard', href: '/reviewer', icon: 'home' }],
    research_admin: [{ label: 'Content', href: '/admin/content', icon: 'file' }, { label: 'Users', href: '/admin/users', icon: 'users' }, { label: 'Activity log', href: '/admin/activity', icon: 'activity' }],
};
const nav = computed(() => [...(navByRole[role.value] ?? [{ label: 'Dashboard', href: '/dashboard', icon: 'home' }]), notif]);
const matches = (h) => path.value === h || (h !== '/author' && path.value.startsWith(h + '/'));
// Only the most specific matching link is current (e.g. /eic/copyediting, not /eic).
const isActive = (h) => matches(h) && !nav.value.some((n) => n.href.length > h.length && matches(n.href));
const initials = computed(() => (auth.value.user?.name ?? '?').split(' ').filter(Boolean).slice(0, 2).map((w) => w[0]).join('').toUpperCase());
const switchRole = (e) => router.post('/role/switch', { role: e.target.value });
</script>

<template>
    <div class="flex min-h-screen bg-surface">
        <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-2 focus:top-2 focus:z-50 focus:rounded focus:bg-white focus:px-3 focus:py-2">Skip to content</a>
        <aside class="sticky top-0 flex h-screen w-62 shrink-0 flex-col bg-navy-900 p-4 text-white">
            <Link href="/" class="mb-5 flex items-center gap-3 px-1" aria-label="ORD Research Portal home">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-600 text-xs font-extrabold">ORD</span>
                <span class="leading-tight"><span class="block text-sm font-bold">Research Portal</span><span class="block text-xs text-white/70">iACADEMY</span></span>
            </Link>
            <div class="mb-5 rounded-lg bg-navy-800 p-3">
                <label for="role-switch" class="block text-[11px] font-bold uppercase tracking-wider text-white/70">Viewing as</label>
                <select v-if="(auth.roles?.length ?? 0) > 1" id="role-switch" :value="role" class="mt-1 w-full rounded bg-navy-700 px-2 py-1.5 text-sm font-semibold text-white" @change="switchRole">
                    <option v-for="r in auth.roles" :key="r" :value="r">{{ label(r) }}</option>
                </select>
                <p v-else id="role-switch" class="mt-1 text-sm font-semibold">{{ label(role) }}</p>
            </div>
            <nav aria-label="Portal" class="flex-1 space-y-1">
                <Link v-for="n in nav" :key="n.href" :href="n.href" class="flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-semibold"
                    :class="isActive(n.href) ? 'bg-navy-700 text-white' : 'text-white/80 hover:bg-navy-800'" :aria-current="isActive(n.href) ? 'page' : undefined">
                    <NavIcon :name="n.icon" />
                    <span class="flex-1">{{ n.label }}</span>
                    <span v-if="n.href === '/notifications' && unread" class="rounded-full bg-bad-700 px-2 text-xs">{{ unread }}</span>
                </Link>
            </nav>
            <div class="border-t border-white/15 pt-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-600 text-xs font-bold" aria-hidden="true">{{ initials }}</span>
                    <div class="min-w-0 text-sm leading-tight"><p class="truncate font-semibold">{{ auth.user?.name }}</p><p class="truncate text-xs text-white/70">{{ label(role) }}</p></div>
                </div>
                <Link href="/logout" method="post" as="button" class="mt-3 w-full rounded-lg px-3 py-2 text-left text-sm font-semibold text-white/80 hover:bg-navy-800">Log out</Link>
            </div>
        </aside>
        <div class="relative min-w-0 flex-1">
            <Link href="/notifications" class="absolute right-8 top-5 z-10 flex h-10 w-10 items-center justify-center rounded-lg border border-line bg-white" :aria-label="`Notifications${unread ? `, ${unread} unread` : ''}`">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10 21a2 2 0 0 0 4 0" /></svg>
                <span v-if="unread" class="absolute right-1.5 top-1.5 h-2.5 w-2.5 rounded-full bg-bad-700" aria-hidden="true"></span>
            </Link>
            <main id="main">
                <p v-if="flash.success" role="status" class="fixed bottom-6 right-6 z-50 rounded-lg bg-ok-100 px-4 py-3 shadow text-sm font-semibold text-ok-700">{{ flash.success }}</p>
                <p v-if="flash.error" role="alert" class="fixed bottom-6 right-6 z-50 rounded-lg bg-bad-100 px-4 py-3 shadow text-sm font-semibold text-bad-700">{{ flash.error }}</p>
                <slot />
            </main>
        </div>
    </div>
</template>
