<script setup>
import { computed, reactive } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import PublicLayout from '../../Layouts/PublicLayout.vue';

defineOptions({ layout: PublicLayout });
const props = defineProps({ issues: { type: Array, default: () => [] }, filters: { type: Object, default: () => ({}) }, subjectAreas: { type: Array, default: () => [] } });
const f = reactive({ q: props.filters?.q ?? '', year: props.filters?.year ?? '', subject_area: props.filters?.subject_area ?? '' });
// The newest issue (sorted year, volume, number descending) is featured; the rest are compact Past issues cards. Filters (q, year, subject_area) apply server-side to all of them.
const sorted = computed(() => [...props.issues].sort((a, b) => b.year - a.year || b.volume - a.volume || b.number - a.number));
const current = computed(() => sorted.value[0] ?? null);
const past = computed(() => sorted.value.slice(1));
const n = (i) => i.articles?.length ?? 0;
const count = (i, withLabel = true) => `${n(i)} ${n(i) === 1 ? 'article' : 'articles'}`;
const authorsOf = (a) => (Array.isArray(a.authors) ? a.authors.map((x) => x.name ?? x).join(', ') : a.authors);
const years = () => [...new Set(props.issues.map((i) => i.year))].sort((a, b) => b - a);
const search = () => router.get('/archive', { q: f.q || undefined, year: f.year || undefined, subject_area: f.subject_area || undefined }, { preserveState: true });
const setSubject = (s) => { f.subject_area = f.subject_area === s ? '' : s; search(); };
const setYear = (y) => { f.year = f.year === String(y) ? '' : String(y); search(); };
</script>

<template>
    <div class="border-b border-line bg-surface">
        <div class="mx-auto max-w-6xl px-4 pb-0 pt-10 sm:px-6">
            <nav aria-label="Breadcrumb" class="text-sm text-muted"><Link href="/">Home</Link> / Research &amp; Publications</nav>
            <h1 class="mt-4 text-4xl font-extrabold">Research &amp; Publications</h1>
            <form role="search" class="mt-6 flex flex-col gap-3 sm:flex-row" @submit.prevent="search">
                <label for="q" class="sr-only">Search by title, author or keyword</label>
                <input id="q" v-model="f.q" type="search" class="field flex-1 py-3" placeholder="Search by title, author or keyword" />
                <button class="btn btn-primary px-6 py-3">Search</button>
            </form>
            <ul class="mt-6 flex gap-6 text-sm font-semibold">
                <li class="border-b-2 border-brand-600 pb-3 text-brand-600" aria-current="page">Journal archive</li>
                <li class="pb-3"><Link href="/pages/journal-access">Journal access</Link></li>
                <li class="pb-3"><Link href="/pages/book-of-abstracts">Book of Abstracts</Link></li>
            </ul>
        </div>
    </div>
    <div class="mx-auto grid max-w-6xl gap-10 px-4 py-10 sm:px-6 lg:grid-cols-[200px_1fr]">
        <div class="space-y-6"><fieldset v-if="years().length" class="space-y-2">
            <legend class="mb-2 text-sm font-bold">Year</legend>
            <label v-for="y in years()" :key="y" class="flex items-center gap-2 text-sm"><input type="checkbox" class="h-4 w-4" :checked="String(f.year) === String(y)" @change="setYear(y)" /> {{ y }}</label>
        </fieldset>
        <fieldset v-if="subjectAreas.length" class="space-y-2"><legend class="mb-2 text-sm font-bold">Subject area</legend><label v-for="s in subjectAreas" :key="s" class="flex items-center gap-2 text-sm"><input type="checkbox" class="h-4 w-4" :checked="f.subject_area === s" @change="setSubject(s)" /> {{ s }}</label></fieldset></div>
        <div class="space-y-6 lg:col-start-2">
            <section v-if="current" class="card flex flex-col gap-6 sm:flex-row" :aria-labelledby="`issue-${current.id}`">
                <div class="flex h-44 w-32 shrink-0 flex-col justify-between rounded-md bg-brand-600 p-3 text-white" aria-hidden="true">
                    <span class="text-[10px] font-bold uppercase tracking-wider">ORD Journal</span>
                    <span class="font-serif text-lg font-bold leading-tight">Vol. {{ current.volume }}<br />Issue {{ current.number }}</span>
                    <span class="text-xs">{{ current.year }}</span>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="flex items-center gap-2 text-sm text-muted"><span class="rounded-full bg-ok-100 px-2.5 py-0.5 text-xs font-semibold text-ok-700">Current issue</span>{{ count(current) }}</p>
                    <h2 :id="`issue-${current.id}`" class="mt-1 text-2xl font-extrabold">Vol. {{ current.volume }}, Issue {{ current.number }} · {{ current.year }}</h2>
                    <template v-for="i in [current]" :key="i.id"><ul class="mt-4 divide-y divide-line border-t border-line">
                        <li v-for="a in i.articles" :key="a.id" class="flex items-start justify-between gap-3 py-3"><div class="min-w-0">
                            <Link :href="`/articles/${a.id}`" class="font-serif text-lg font-bold hover:text-brand-600">{{ a.title }}</Link>
                            <p class="mt-0.5 text-sm text-muted">{{ authorsOf(a) }}<template v-if="a.pages"> · pp. {{ a.pages }}</template></p></div>
                            <a v-if="a.pdf_url" :href="a.pdf_url" class="shrink-0 rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700" :aria-label="`Download PDF: ${a.title}`">PDF</a>
                        </li>
                    </ul></template>
                </div>
            </section>
            <section v-if="past.length" aria-labelledby="past-issues">
                <h2 id="past-issues" class="text-2xl font-extrabold">Past issues</h2>
                <div class="mt-4 grid items-start gap-4 md:grid-cols-2 xl:grid-cols-3">
                    <details v-for="i in past" :key="i.id" class="card group p-0">
                        <summary class="flex cursor-pointer list-none items-center gap-4 rounded-xl p-4">
                            <span class="flex h-20 w-14 shrink-0 flex-col justify-end rounded bg-navy-800 p-1.5 text-[10px] font-bold text-white" aria-hidden="true">Vol. {{ i.volume }}</span>
                            <span><span class="block font-bold">Vol. {{ i.volume }}, Issue {{ i.number }}</span><span class="block text-sm text-muted">{{ i.year }} · {{ count(i, false) }}</span><span class="mt-1 block text-xs font-semibold text-brand-600 group-open:hidden">Show articles</span><span class="mt-1 hidden text-xs font-semibold text-brand-600 group-open:block">Hide articles</span></span>
                        </summary>
                        <div class="border-t border-line px-4"><ul class="divide-y divide-line">
                        <li v-for="a in i.articles" :key="a.id" class="flex items-start justify-between gap-3 py-3"><div class="min-w-0">
                            <Link :href="`/articles/${a.id}`" class="font-serif text-lg font-bold hover:text-brand-600">{{ a.title }}</Link>
                            <p class="mt-0.5 text-sm text-muted">{{ authorsOf(a) }}<template v-if="a.pages"> · pp. {{ a.pages }}</template></p></div>
                            <a v-if="a.pdf_url" :href="a.pdf_url" class="shrink-0 rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700" :aria-label="`Download PDF: ${a.title}`">PDF</a>
                        </li>
                    </ul></div>
                    </details>
                </div>
            </section>
            <p v-if="!issues.length" class="text-muted">No issues match your search.</p>
        </div>
    </div>
</template>
