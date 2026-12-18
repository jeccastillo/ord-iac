<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import PortalLayout from '../../Layouts/PortalLayout.vue';
import PageHeader from '../../Components/PageHeader.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import StageTracker from '../../Components/StageTracker.vue';
import CommentThread from '../../Components/CommentThread.vue';
import Tabs from '../../Components/Tabs.vue';
import { fmtDate, authorsText } from '../../utils/format';

defineOptions({ layout: PortalLayout });
// Assumed: manuscript{id,title,abstract,status,stage?,authors,keywords,submitted_at,files[{id,kind,name,size,url}]}; reviews[{id,reviewer_name,recommendation,scores,comments_to_authors,comments_confidential,status}]
const props = defineProps({ manuscript: { type: Object, required: true }, reviewerSuggestions: { type: Array, default: () => [] }, reviews: { type: Array, default: () => [] }, comments: { type: Array, default: () => [] }, assignments: { type: Array, default: () => [] }, reviewSummary: { type: Object, default: null } });
// Computed so Inertia visits (POST then redirect back) refresh the page instead of showing the first props forever.
const m = computed(() => props.manuscript);
const base = computed(() => `/eic/manuscripts/${m.value.id}`);
const q = ref('');
const shown = () => props.reviewerSuggestions.filter((r) => `${r.name} ${r.expertise}`.toLowerCase().includes(q.value.toLowerCase()));
const assign = (r) => router.post(`${base.value}/assign-reviewer`, { reviewer_id: r.id }, { preserveScroll: true });
const desk = (decision) => router.post(`${base.value}/desk-decision`, { decision });
const dForm = useForm({ decision: '', comments: '', revision_deadline: '' });
const needsDeadline = computed(() => /^(minor|major)_revisions$/.test(dForm.decision));
const tomorrow = new Date(Date.now() + 864e5).toISOString().slice(0, 10);
const decide = () => dForm.transform((d) => ({ ...d, revision_deadline: needsDeadline.value && d.revision_deadline ? d.revision_deadline : undefined })).post(`${base.value}/decide`);
const typeLabels = { original_research: "Original research", review_article: "Review article", short_communication: "Short communication", case_study: "Case study" };
const fileLabel = { identified: 'With author details · EIC only', anonymized: 'Without author details · for reviewers' };
const rubricCols = [['originality', 'Originality'], ['methodology', 'Method'], ['clarity', 'Clarity'], ['literature', 'Literature']];
const avg = (sc) => { const v = rubricCols.map(([k]) => Number(sc?.[k])).filter(Boolean); return v.length ? (v.reduce((a, b) => a + b, 0) / v.length).toFixed(2) : '—'; };
const daysAgo = () => { const d = Math.floor((Date.now() - new Date(m.value.submitted_at)) / 864e5); return isNaN(d) ? '' : d <= 0 ? 'Received today' : `Received ${d} day${d === 1 ? '' : 's'} ago`; };
const keywords = () => (Array.isArray(m.value.keywords) ? m.value.keywords.join(', ') : m.value.keywords ?? '');
const reviewTabs = [{ id: 'authors', label: 'Comments for authors' }, { id: 'confidential', label: 'Confidential to you' }];
const inDesk = /^(submitted|under_desk_review)$/;
const canDecide = /^(under_review|revision_submitted)$/;
const decisions = [['accept', 'Accept'], ['minor_revisions', 'Minor revisions'], ['major_revisions', 'Major revisions'], ['reject', 'Reject']];
</script>

<template>
    <Head :title="`Desk · ${m.title}`" />
    <PageHeader title="Desk review" :crumb="`Desk review queue / ${m.id}`"><span v-if="daysAgo()" class="rounded-full bg-warn-100 px-2.5 py-0.5 text-xs font-semibold text-warn-700">{{ daysAgo() }}</span><span v-if="reviewSummary && reviewSummary.assigned" class="rounded-full bg-ok-100 px-2.5 py-0.5 text-xs font-semibold text-ok-700">{{ reviewSummary.completed }} of {{ reviewSummary.assigned }} reviews in</span><StatusBadge :status="m.status" /></PageHeader>
    <div class="space-y-6 p-8">
        <section class="card" aria-labelledby="t">
            <div class="flex flex-wrap items-start justify-between gap-6"><div class="min-w-0 flex-1"><p v-if="m.article_type || m.subject_area" class="mb-3 flex flex-wrap gap-2"><span v-if="m.article_type" class="rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-700">{{ typeLabels[m.article_type] ?? m.article_type }}</span><span v-if="m.subject_area" class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">{{ m.subject_area }}</span></p>
            <h2 id="t" class="font-serif text-2xl font-bold">{{ m.title }}</h2></div>
            <dl class="grid grid-cols-[auto_auto] gap-x-6 gap-y-1 text-sm"><dt class="text-muted">Manuscript ID</dt><dd class="font-bold">{{ m.id }}</dd><dt class="text-muted">Received</dt><dd class="font-bold">{{ fmtDate(m.submitted_at) }}</dd><template v-if="keywords()"><dt class="text-muted">Keywords</dt><dd class="font-bold">{{ keywords() }}</dd></template></dl></div>
            <p class="mt-2 text-sm text-muted">{{ authorsText(m.authors) || "No authors recorded" }} · <strong class="text-warn-700">author names visible to you only</strong></p>
            
            <div class="mt-6"><StageTracker :stage="m.stage" :status="m.status" /></div>
        </section>
        <div class="grid gap-6 xl:grid-cols-[1fr_380px]">
            <div class="space-y-6">
                <section class="card" aria-labelledby="f"><h2 id="f" class="text-lg font-bold">Files</h2>
                    <ul class="mt-4 grid gap-3 sm:grid-cols-2">
                        <li v-for="f in m.files ?? []" :key="f.id" class="flex items-center justify-between gap-3 rounded-lg border border-line p-4"><div class="min-w-0"><p class="truncate text-sm font-bold">{{ f.name }}</p><p class="text-xs text-muted">{{ fileLabel[f.kind] ?? f.kind }}<template v-if="f.size"> · {{ Math.max(1, Math.round(f.size / 1024)) }} KB</template></p></div><a :href="f.url" class="btn shrink-0" :aria-label="`Download ${f.name}`">↓</a></li>
                    </ul>
                </section>
                <section v-if="m.abstract" class="card"><h2 class="text-lg font-bold">Abstract</h2><p class="mt-3 font-serif leading-7">{{ m.abstract }}</p></section>
                <section v-if="reviews.length" class="card" aria-labelledby="rv"><h2 id="rv" class="text-lg font-bold">Reviews</h2>
                    <div class="mt-4 overflow-x-auto"><table class="w-full text-left text-sm"><caption class="sr-only">Review scores</caption><thead><tr class="border-b border-line text-xs uppercase tracking-wider text-slate-600"><th scope="col" class="py-2 pr-3">Reviewer</th><th v-for="[k, l] in rubricCols" :key="k" scope="col" class="px-2 py-2">{{ l }}</th><th scope="col" class="px-2 py-2">Average</th><th scope="col" class="px-2 py-2">Recommends</th></tr></thead><tbody><tr v-for="r in reviews" :key="r.id" class="border-b border-line last:border-0"><td class="py-2 pr-3 font-semibold">{{ r.reviewer_name }}</td><td v-for="[k] in rubricCols" :key="k" class="px-2 py-2">{{ r.scores?.[k] ?? '—' }}</td><td class="px-2 py-2 font-bold">{{ avg(r.scores) }}</td><td class="px-2 py-2"><StatusBadge :status="r.recommendation" /></td></tr></tbody></table></div>
                    <div class="mt-6"><Tabs id="rv" label="Review comments" :tabs="reviewTabs">
                        <template #authors><article v-for="r in reviews" :key="r.id" class="mb-4 last:mb-0"><h3 class="font-bold">{{ r.reviewer_name ?? 'Reviewer' }}</h3><p class="mt-1 whitespace-pre-line text-sm">{{ r.comments_to_authors || '—' }}</p></article></template>
                        <template #confidential><article v-for="r in reviews" :key="r.id" class="mb-4 last:mb-0"><h3 class="font-bold">{{ r.reviewer_name ?? 'Reviewer' }}</h3><p class="mt-1 whitespace-pre-line text-sm">{{ r.comments_confidential || '—' }}</p></article></template>
                    </Tabs></div>
                </section>
                <section class="card" aria-labelledby="c"><h2 id="c" class="mb-4 text-lg font-bold">Comments</h2><CommentThread :comments="comments" :post-url="`${base}/comments`" :visibilities="['everyone', 'reviewers', 'confidential', 'staff']" /></section>
            </div>
            <div class="space-y-6">
                <section class="card" aria-labelledby="rs"><h2 id="rs" class="text-lg font-bold">Reviewers</h2>
                    <ul v-if="assignments.length" class="mt-4 space-y-2" aria-label="Assigned reviewers"><li v-for="a in assignments" :key="a.id" class="flex items-center justify-between gap-3 rounded-lg border border-line p-3 text-sm"><div><p class="font-bold">{{ a.reviewer_name }}</p><p v-if="a.due_at" class="text-muted">Due {{ fmtDate(a.due_at) }}</p></div><StatusBadge :status="a.status" /></li></ul>
                    <label for="rq" class="label mt-4">Search by expertise</label><input id="rq" v-model="q" class="field" placeholder="e.g. data science" />
                    <ul class="mt-4 space-y-3">
                        <li v-for="r in shown()" :key="r.id" class="flex items-center justify-between gap-3 rounded-lg border border-line p-3">
                            <div class="min-w-0 text-sm"><p class="font-bold">{{ r.name }}</p><p class="text-muted">{{ r.expertise }}<template v-if="r.avg_turnaround"> · {{ Math.round(r.avg_turnaround) }}-day avg</template></p><p v-if="!r.active" class="text-warn-700">Not active</p></div>
                            <button type="button" class="btn shrink-0" :disabled="!r.active" @click="assign(r)">Assign<span class="sr-only"> {{ r.name }}</span></button>
                        </li>
                        <li v-if="!shown().length" class="text-sm text-muted">No matching reviewers.</li>
                    </ul>
                </section>
                <section v-if="inDesk.test(m.status)" class="card space-y-3" aria-labelledby="dd"><h2 id="dd" class="text-lg font-bold">Desk decision</h2>
                    <button type="button" class="btn btn-primary w-full py-3" @click="desk('send_to_review')">Send to peer review</button>
                    <button type="button" class="btn w-full py-3" @click="desk('return_for_formatting')">Return for formatting</button>
                    <button type="button" class="btn btn-danger w-full py-3" @click="desk('desk_reject')">Desk reject</button>
                </section>
                <form v-if="canDecide.test(m.status)" class="card space-y-4" aria-labelledby="dc" @submit.prevent="decide"><h2 id="dc" class="text-lg font-bold">Decision</h2>
                    <fieldset><legend class="sr-only">Outcome</legend>
                        <label v-for="[v, l] in decisions" :key="v" class="mb-2 flex items-center gap-3 rounded-lg border p-3 text-sm font-semibold" :class="dForm.decision === v ? 'border-brand-600 bg-brand-50' : 'border-line'"><input v-model="dForm.decision" type="radio" name="decision" :value="v" required /> {{ l }}</label>
                    </fieldset>
                    <div v-if="needsDeadline"><label for="revision_deadline" class="label">Revision deadline</label><input id="revision_deadline" v-model="dForm.revision_deadline" type="date" :min="tomorrow" class="field" /><p v-if="dForm.errors.revision_deadline" class="err" role="alert">{{ dForm.errors.revision_deadline }}</p></div>
                    <div><label for="dcm" class="label">Message to authors</label><textarea id="dcm" v-model="dForm.comments" rows="4" class="field"></textarea><p v-if="dForm.errors.decision" class="err" role="alert">{{ dForm.errors.decision }}</p></div>
                    <button class="btn btn-primary w-full py-3" :disabled="dForm.processing">Release decision</button>
                </form>
            </div>
        </div>
    </div>
</template>
