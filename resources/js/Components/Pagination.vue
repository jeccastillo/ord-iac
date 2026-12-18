<script setup>
import { Link } from '@inertiajs/vue3';
// Laravel paginator `links` array [{url,label,active}] — labels may contain HTML entities.
defineProps({ links: { type: Array, default: () => [] } });
const text = (l) => l.replace(/&laquo;|&lsaquo;/g, '‹').replace(/&raquo;|&rsaquo;/g, '›').replace(/<[^>]+>/g, '');
</script>

<template>
    <nav v-if="links.length > 3" aria-label="Pagination" class="flex flex-wrap gap-1 py-4">
        <template v-for="(l, i) in links" :key="i">
            <Link v-if="l.url" :href="l.url" class="rounded-lg border px-3 py-1.5 text-sm font-semibold" :class="l.active ? 'border-brand-600 bg-brand-600 text-white' : 'border-line hover:bg-surface'" :aria-current="l.active ? 'page' : undefined">{{ text(l.label) }}</Link>
            <span v-else class="rounded-lg border border-line px-3 py-1.5 text-sm text-slate-500">{{ text(l.label) }}</span>
        </template>
    </nav>
</template>
