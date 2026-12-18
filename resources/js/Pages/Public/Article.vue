<script setup>
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import { fmtDate, authorsText } from '../../utils/format';

defineOptions({ layout: PublicLayout });
const props = defineProps({ article: { type: Object, required: true }, related: { type: Array, default: () => [] } });
const affiliations = () => [...new Set((Array.isArray(props.article.authors) ? props.article.authors : []).map((a) => a?.affiliation).filter(Boolean))];
const keywords = () => (Array.isArray(props.article.keywords) ? props.article.keywords : String(props.article.keywords ?? '').split(',').map((k) => k.trim()).filter(Boolean));
const cite = () => `${authorsText(props.article.authors)} (${new Date(props.article.published_at).getFullYear() || 'n.d.'}). ${props.article.title}. ORD Journal.${props.article.doi ? ' https://doi.org/' + props.article.doi : ''}`;
const copied = ref(false);
const copy = async () => { await navigator.clipboard?.writeText(cite()); copied.value = true; setTimeout(() => (copied.value = false), 2000); };
</script>

<template>
    <div class="mx-auto grid max-w-6xl gap-10 px-4 py-10 sm:px-6 lg:grid-cols-[1fr_300px]">
        <article class="min-w-0">
            <nav aria-label="Breadcrumb" class="text-sm text-brand-600"><Link href="/archive">Research &amp; Publications</Link><template v-if="article.issue"> / <span>Vol. {{ article.issue.volume }}, Issue {{ article.issue.number }} ({{ article.issue.year }})</span></template></nav>
            <p v-if="article.article_type_label || article.subject_area" class="mt-5 flex flex-wrap gap-2"><span v-if="article.article_type_label" class="rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700">{{ article.article_type_label }}</span><span v-if="article.subject_area" class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">{{ article.subject_area }}</span><span v-if="article.pdf_url" class="rounded-full bg-ok-100 px-3 py-1 text-xs font-semibold text-ok-700">Open access</span></p>
            <h1 class="mt-4 font-serif text-3xl font-bold leading-tight sm:text-4xl">{{ article.title }}</h1>
            <p class="mt-6 font-bold">{{ authorsText(article.authors) }}</p>
            <p v-for="a in affiliations()" :key="a" class="mt-1 text-sm text-muted">{{ a }}</p>
            <dl class="mt-6 flex flex-wrap gap-x-10 gap-y-3 border-y border-line py-4 text-sm">
                <div v-if="article.received_at"><dt class="text-muted">Received</dt><dd class="font-bold">{{ fmtDate(article.received_at) }}</dd></div>
                <div v-if="article.accepted_at"><dt class="text-muted">Accepted</dt><dd class="font-bold">{{ fmtDate(article.accepted_at) }}</dd></div>
                <div><dt class="text-muted">Published</dt><dd class="font-bold">{{ fmtDate(article.published_at) }}</dd></div>
                <div v-if="article.pages"><dt class="text-muted">Pages</dt><dd class="font-bold">{{ article.pages }}</dd></div>
                <div v-if="article.doi"><dt class="text-muted">DOI</dt><dd class="font-bold break-all">{{ article.doi }}</dd></div>
            </dl>
            <h2 class="mt-8 text-xl font-bold">Abstract</h2>
            <p class="mt-4 font-serif text-lg leading-8">{{ article.abstract }}</p>
            <template v-if="keywords().length">
                <h2 class="mt-8 text-sm font-bold">Keywords</h2>
                <ul class="mt-2 flex flex-wrap gap-2"><li v-for="k in keywords()" :key="k" class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">{{ k }}</li></ul>
            </template>
            <section class="mt-8 rounded-xl border border-line bg-surface p-5" aria-labelledby="cite"><h2 id="cite" class="text-sm font-bold">How to cite</h2><p class="mt-2 text-sm">{{ cite() }}</p></section>
        </article>
        <aside class="space-y-3" aria-label="Article actions">
            <a v-if="article.pdf_url" :href="article.pdf_url" class="btn btn-primary w-full py-3">Download PDF</a>
            <button type="button" class="btn w-full py-3" @click="copy">{{ copied ? 'Citation copied' : 'Copy citation' }}</button>
            <section v-if="article.issue" class="card" aria-labelledby="in-issue"><p id="in-issue" class="eyebrow">In this issue</p><p class="mt-2 font-bold">Vol. {{ article.issue.volume }}, Issue {{ article.issue.number }}</p><p class="text-sm text-muted">{{ article.issue.year }}</p><Link href="/archive" class="mt-2 inline-block text-sm font-bold text-brand-600">View issue →</Link></section>
            <section v-if="related.length" class="card" aria-labelledby="rel"><p id="rel" class="eyebrow">Related articles</p><ul class="mt-3 space-y-3"><li v-for="r in related" :key="r.id"><Link :href="`/articles/${r.id}`" class="font-serif font-bold hover:text-brand-600">{{ r.title }}</Link></li></ul></section>
            <span class="sr-only" role="status">{{ copied ? 'Citation copied to clipboard' : '' }}</span>
        </aside>
    </div>
</template>
