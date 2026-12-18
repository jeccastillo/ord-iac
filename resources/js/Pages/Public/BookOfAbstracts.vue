<script setup>
import { Link } from '@inertiajs/vue3';
import PublicLayout from '../../Layouts/PublicLayout.vue';

defineOptions({ layout: PublicLayout });
// Props per docs/ARCHITECTURE.md: issues[{id,volume,number,year,articles[{id,title,authors[{name,affiliation}],abstract,keywords}]}], newest first
defineProps({ issues: { type: Array, default: () => [] } });
const kw = (k) => (Array.isArray(k) ? k.join(', ') : k ?? '');
</script>

<template>
    <div class="border-b border-line bg-surface">
        <div class="mx-auto max-w-4xl px-4 py-10 sm:px-6">
            <nav aria-label="Breadcrumb" class="text-sm text-muted"><Link href="/">Home</Link> / Book of Abstracts</nav>
            <h1 class="mt-4 font-serif text-4xl font-bold">Book of Abstracts</h1>
            <p class="mt-3 text-muted">Abstracts of every published article, by issue. See the <Link href="/pages/book-of-abstracts" class="font-semibold text-brand-600 underline">introduction</Link> for background.</p>
        </div>
    </div>
    <div class="mx-auto max-w-4xl space-y-12 px-4 py-10 sm:px-6" data-testid="book-of-abstracts">
        <section v-for="i in issues" :key="i.id" :aria-labelledby="`boa-issue-${i.id}`">
            <h2 :id="`boa-issue-${i.id}`" class="border-b border-line pb-2 font-serif text-2xl font-bold">Vol. {{ i.volume }}, Issue {{ i.number }} · {{ i.year }}</h2>
            <article v-for="a in i.articles" :key="a.id" class="border-b border-line py-6 last:border-0">
                <h3 class="font-serif text-xl font-bold"><Link :href="`/articles/${a.id}`" class="hover:text-brand-600">{{ a.title }}</Link></h3>
                <p class="mt-1 text-sm text-muted">{{ (a.authors ?? []).map((x) => x.name).join(', ') }}</p>
                <p class="mt-3 font-serif leading-7">{{ a.abstract }}</p>
                <p v-if="kw(a.keywords)" class="mt-3 text-sm"><span class="font-bold">Keywords:</span> {{ kw(a.keywords) }}</p>
            </article>
        </section>
        <p v-if="!issues.length" class="text-center text-muted">No abstracts have been published yet.</p>
    </div>
</template>
