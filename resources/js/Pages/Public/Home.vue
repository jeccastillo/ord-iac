<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import PublicLayout from '../../Layouts/PublicLayout.vue';
import { fmtDate, authorsText } from '../../utils/format';

defineOptions({ layout: PublicLayout });
const props = defineProps({ news: { type: Array, default: () => [] }, latestArticles: { type: Array, default: () => [] }, activities: { type: Array, default: () => [] } });
// Current issue = the issue of the newest published article (article.issue{id,volume,number,year}, null when unassigned).
const issue = computed(() => props.latestArticles.find((a) => a.issue)?.issue ?? null);
const inIssue = computed(() => (issue.value ? props.latestArticles.filter((a) => a.issue?.id === issue.value.id).length : 0));
const tracks = [
    { title: 'Publish an article', tag: 'Double-blind review', steps: [['Submit', 'Upload two Word files: with and without author names.'], ['Review', 'The Editor-in-Chief checks it, then reviewers score it.'], ['Publish', 'After revision and copyediting, it joins an issue.']], cta: 'Read author guidelines', href: '/pages/article-submission' },
    { title: 'Fund a research project', tag: 'Call open', steps: [['Propose', 'Send your proposal, budget and timeline to an open call.'], ['Evaluate', 'Technical and ethics panels review it side by side.'], ['Get funded', 'The Research Director issues a Notice of Decision.']], cta: 'See the call for proposals', href: '/pages/project-submission' },
];
</script>

<template>
    <section class="bg-navy-900 text-white">
        <div class="mx-auto grid max-w-6xl items-center gap-10 px-4 py-16 sm:px-6 md:py-24 lg:grid-cols-[1.4fr_1fr]">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-blue-300">Office of Research &amp; Development</p>
                <h1 class="mt-4 text-4xl font-extrabold leading-tight sm:text-5xl lg:text-6xl">Research that builds what's next.</h1>
                <p class="mt-6 max-w-xl text-lg text-white/85">Publish your work in the ORD journal, apply for research funding, and follow every step of review from one portal.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <Link href="/author/manuscripts/create" class="btn border-white bg-white px-5 py-3">Submit a manuscript</Link>
                    <Link href="/pages/project-submission" class="btn border-white/60 bg-transparent px-5 py-3 text-white hover:bg-white/10">Apply for a research grant</Link>
                </div>
            </div>
            <div class="flex gap-5 rounded-2xl bg-white p-6 text-ink">
                <div v-if="issue" class="flex h-40 w-28 shrink-0 flex-col justify-between rounded-md bg-brand-600 p-3 text-white" aria-hidden="true"><span class="text-[10px] font-bold uppercase tracking-wider">ORD Journal</span><span class="font-serif text-lg font-bold leading-tight">Vol. {{ issue.volume }}<br />Issue {{ issue.number }}</span><span class="text-xs">{{ issue.year }}</span></div>
                <div>
                    <p class="eyebrow">{{ issue ? 'Current issue' : 'Latest research' }}</p>
                    <p class="mt-1 text-xl font-bold">{{ issue ? `Vol. ${issue.volume}, Issue ${issue.number} · ${issue.year}` : 'ORD Journal' }}</p>
                    <p class="mt-2 text-sm text-muted">{{ issue ? `${inIssue} peer-reviewed ${inIssue === 1 ? 'article' : 'articles'} in computing, business and design.` : 'Peer-reviewed articles in computing, business and design.' }}</p>
                    <Link href="/archive" class="mt-4 inline-block text-sm font-bold text-brand-600">{{ issue ? 'Read the issue →' : 'Browse the archive →' }}</Link>
                </div>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 py-16 sm:px-6" aria-labelledby="how">
        <p class="eyebrow">How it works</p>
        <h2 id="how" class="mt-1 text-3xl font-extrabold">Two tracks, one portal</h2>
        <div class="mt-8 grid gap-6 md:grid-cols-2">
            <article v-for="t in tracks" :key="t.title" class="card">
                <div class="flex items-center justify-between gap-2"><h3 class="text-xl font-bold">{{ t.title }}</h3><span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700">{{ t.tag }}</span></div>
                <ol class="mt-6 grid gap-4 sm:grid-cols-3">
                    <li v-for="(s, i) in t.steps" :key="s[0]"><span class="flex h-7 w-7 items-center justify-center rounded-full border-2 border-brand-600 text-xs font-bold text-brand-600">{{ i + 1 }}</span><p class="mt-2 font-bold">{{ s[0] }}</p><p class="mt-1 text-sm text-muted">{{ s[1] }}</p></li>
                </ol>
                <Link :href="t.href" class="btn mt-6">{{ t.cta }}</Link>
            </article>
        </div>
    </section>

    <section class="mx-auto max-w-6xl px-4 pb-16 sm:px-6" aria-labelledby="latest">
        <div class="flex items-end justify-between gap-4">
            <div><p class="eyebrow">Latest articles</p><h2 id="latest" class="mt-1 text-3xl font-extrabold">Newly published</h2></div>
            <Link href="/archive" class="text-sm font-bold text-brand-600">Browse the archive →</Link>
        </div>
        <div class="mt-8 grid gap-6 md:grid-cols-3">
            <article v-for="a in latestArticles" :key="a.id" class="card flex flex-col">
                <p v-if="a.subject_area" class="mb-3"><span class="rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-700">{{ a.subject_area }}</span></p>
                <h3 class="font-serif text-xl font-bold leading-snug"><Link :href="`/articles/${a.id}`" class="hover:text-brand-600">{{ a.title }}</Link></h3>
                <p class="mt-3 text-sm text-muted">{{ authorsText(a.authors) }}</p>
                <p class="mt-auto pt-4 text-sm text-muted">Published {{ fmtDate(a.published_at) }}</p>
            </article>
            <p v-if="!latestArticles.length" class="text-muted">No articles published yet.</p>
        </div>
    </section>

    <section class="mx-auto grid max-w-6xl gap-6 px-4 pb-20 sm:px-6 md:grid-cols-2">
        <div class="rounded-xl border border-brand-100 bg-brand-50 p-6">
            <p class="eyebrow">Call for proposals</p>
            <h2 class="mt-2 text-2xl font-extrabold">Internal research grants</h2>
            <p class="mt-3 text-muted">Open to iACADEMY faculty, staff and student researchers. See the current call, eligibility and budget cap.</p>
            <Link href="/pages/project-submission" class="btn btn-primary mt-6">Apply now</Link>
        </div>
        <div class="card">
            <p class="eyebrow">News &amp; activities</p>
            <ul class="mt-4 divide-y divide-line">
                <li v-for="n in (news.length ? news : activities)" :key="n.id ?? n.title" class="flex gap-5 py-3 text-sm">
                    <span class="w-16 shrink-0 font-bold text-brand-600">{{ fmtDate(n.published_at ?? n.date, { month: 'short', day: 'numeric' }) }}</span>
                    <span>{{ n.title }}</span>
                </li>
                <li v-if="!news.length && !activities.length" class="py-3 text-sm text-muted">No news yet.</li>
            </ul>
        </div>
    </section>
</template>
