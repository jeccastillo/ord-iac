<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import PortalLayout from '../../Layouts/PortalLayout.vue';
import PageHeader from '../../Components/PageHeader.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import StageTracker from '../../Components/StageTracker.vue';
import FileDrop from '../../Components/FileDrop.vue';
import CommentThread from '../../Components/CommentThread.vue';
import Tabs from '../../Components/Tabs.vue';
import { fmtDate, fmtDateTime } from '../../utils/format';

defineOptions({ layout: PortalLayout });
// Props: manuscript{id,title,abstract,status,stage?,statusHistory[{from_status,to_status,created_at}],decision?{decision,notes,created_at},comments[{id,body,created_at,visibility,user{name}}]}, canRevise
const props = defineProps({ manuscript: { type: Object, required: true }, canRevise: Boolean });
// Computed so the page follows Inertia prop updates after the revision POST.
const m = computed(() => props.manuscript);
const form = useForm({ revision: null, response_matrix: null });
const submit = () => form.post(`/author/manuscripts/${m.value.id}/revise`, { forceFormData: true });
const outcome = computed(() => m.value.decision?.decision ?? m.value.decision?.outcome ?? null);
const label = (v) => String(v ?? '').replace(/_/g, ' ').replace(/^./, (c) => c.toUpperCase());
const due = computed(() => m.value.decision?.revision_due_at ?? null);
const daysLeft = computed(() => (due.value ? Math.ceil((new Date(due.value) - Date.now()) / 864e5) : null));
const feedbackTabs = computed(() => [...(m.value.reviewComments ?? []).map((r) => ({ id: `r${r.id}`, label: r.reviewer_label, text: r.comments_to_authors, submitted_at: r.submitted_at })), { id: 'editor', label: "Editor's comments" }]);
const revisionKind = computed(() => (/major/.test(m.value.status) ? 'major' : /minor/.test(m.value.status) ? 'minor' : null));
</script>

<template>
    <Head :title="m.title" />
    <PageHeader :title="outcome ? `Decision: ${label(outcome).toLowerCase()}` : (m.title || 'Untitled draft')" :crumb="`My submissions / ${m.id}`">
        <StatusBadge :status="m.status" /><Link href="/author" class="btn">Back to dashboard</Link>
    </PageHeader>
    <div class="space-y-6 p-8">
        <p v-if="revisionKind || canRevise" class="rounded-xl border border-warn-100 bg-warn-100 px-5 py-4 text-sm text-warn-700"><strong>Revisions required<template v-if="revisionKind"> ({{ revisionKind }})</template>.</strong> Please upload your revised manuscript and a Response to Reviewers matrix<template v-if="due"> by <strong>{{ fmtDate(due) }}</strong></template>.<span v-if="daysLeft !== null" class="float-right font-semibold">{{ daysLeft > 0 ? `${daysLeft} day${daysLeft === 1 ? '' : 's'} left` : 'Deadline passed' }}</span></p>
        <section class="card"><StageTracker :stage="m.stage" :status="m.status" /></section>
        <div class="grid gap-6 xl:grid-cols-[1fr_340px]">
            <div class="space-y-6">
                <section class="card"><h2 class="text-lg font-bold">{{ m.title }}</h2>
                    <div v-if="m.decision" class="mt-4 border-t border-line pt-4"><h3 class="font-bold">Editor's decision</h3><p class="mt-2"><StatusBadge :status="outcome" /> <span class="ml-2 text-sm text-muted">{{ fmtDateTime(m.decision.created_at ?? m.decision.decided_at) }}</span></p><p v-if="m.decision.notes ?? m.decision.summary ?? m.decision.comments" class="mt-3 whitespace-pre-line">{{ m.decision.notes ?? m.decision.summary ?? m.decision.comments }}</p></div>
                    <p v-if="m.abstract" class="mt-4 border-t border-line pt-4 font-serif leading-7">{{ m.abstract }}</p>
                </section>
                <section class="card" aria-labelledby="fb"><h2 id="fb" class="mb-1 text-lg font-bold">Feedback</h2><p v-if="(m.reviewComments ?? []).length" class="mb-3 text-sm text-muted">Reviewer names are hidden. Confidential notes to the Editor-in-Chief are not shown.</p>
                    <Tabs id="fb" label="Feedback on your manuscript" :tabs="feedbackTabs">
                        <template v-for="t in feedbackTabs" :key="t.id" #[t.id]>
                            <template v-if="t.id === 'editor'"><CommentThread :comments="m.comments ?? []" /></template>
                            <template v-else><p v-if="t.submitted_at" class="text-xs text-muted">Submitted {{ fmtDateTime(t.submitted_at) }}</p><p class="mt-2 whitespace-pre-line">{{ t.text }}</p></template>
                        </template>
                    </Tabs>
                </section>
            </div>
            <div class="space-y-6">
                <form v-if="canRevise" class="card space-y-5" aria-labelledby="rev" @submit.prevent="submit">
                    <h2 id="rev" class="text-lg font-bold">Upload your revision</h2>
                    <FileDrop id="revision" v-model="form.revision" label="Revised manuscript" accept=".docx" :error="form.errors.revision" />
                    <FileDrop id="response_matrix" v-model="form.response_matrix" label="Response to Reviewers matrix" accept=".docx,.pdf" :error="form.errors.response_matrix" />
                    <button class="btn btn-primary w-full py-3" :disabled="form.processing || !form.revision || !form.response_matrix">Submit revision</button>
                </form>
                <section class="card" aria-labelledby="hist">
                    <h2 id="hist" class="text-lg font-bold">Status history</h2>
                    <ol class="mt-4 space-y-4 border-l-2 border-line pl-4">
                        <li v-for="(h, i) in m.statusHistory ?? []" :key="i"><StatusBadge :status="h.to_status ?? h.status" /><p class="mt-1 text-xs text-muted">{{ fmtDateTime(h.created_at) }}</p><p v-if="h.note" class="text-sm">{{ h.note }}</p></li>
                        <li v-if="!(m.statusHistory ?? []).length" class="text-sm text-muted">No status changes recorded yet.</li>
                    </ol>
                </section>
            </div>
        </div>
    </div>
</template>
