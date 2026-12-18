<script setup>
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import PortalLayout from '../../Layouts/PortalLayout.vue';
import PageHeader from '../../Components/PageHeader.vue';
import MetricCards from '../../Components/MetricCards.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import StageTracker from '../../Components/StageTracker.vue';
import DataTable from '../../Components/DataTable.vue';
import { fmtDate } from '../../utils/format';

defineOptions({ layout: PortalLayout });
const props = defineProps({ manuscripts: { type: Array, default: () => [] }, stats: { type: Object, default: () => ({}) } });
const name = computed(() => usePage().props.auth?.user?.name?.split(' ')[0] ?? '');
const labels = { active: 'Active submissions', in_review: 'In peer review', published: 'Published', drafts: 'Drafts' };
const cards = computed(() => Object.entries(props.stats ?? {}).map(([k, v]) => ({ label: labels[k] ?? k.replace(/_/g, ' ').replace(/^./, (c) => c.toUpperCase()), value: v })));
const tab = ref('all');
const done = /^(published|rejected|desk_rejected|withdrawn)$/;
const rows = computed(() => props.manuscripts.filter((m) => tab.value === 'all' || (tab.value === 'published' ? m.status === 'published' : !done.test(m.status) && m.status !== 'draft')));
const featured = computed(() => props.manuscripts.find((m) => m.status !== 'draft' && !done.test(m.status)));
const notes = { submitted: 'The Editor-in-Chief will check your submission.', under_desk_review: 'The Editor-in-Chief is checking your submission.', awaiting_reviewers: 'Reviewers are being invited.', under_review: 'Reviewers are evaluating your manuscript.', accepted: 'Your manuscript was accepted; copyediting comes next.', revision_submitted: 'Your revision is with the Editor-in-Chief.', copyediting: 'Your manuscript is being copyedited.' };
const action = /^(minor_revisions|major_revisions|returned_for_formatting)$/;
const cols = [{ key: 'title', label: 'Manuscript' }, { key: 'reference', label: 'ID' }, { key: 'updated_at', label: 'Last update' }, { key: 'status', label: 'Status' }, { key: 'action', label: '' }];
const tabs = [['all', 'All'], ['active', 'Active'], ['published', 'Published']];
</script>

<template>
    <PageHeader title="Author dashboard" :crumb="`Welcome back, ${name}`"><Link href="/author/manuscripts/create" class="btn btn-primary">+ New submission</Link></PageHeader>
    <div class="space-y-6 p-8">
        <MetricCards :items="cards" />
        <section v-if="featured" class="card" aria-labelledby="feat">
            <div class="flex items-start justify-between gap-4"><div><p class="text-sm text-muted">{{ featured.reference ? featured.reference + ' · ' : '' }}{{ featured.submitted_at ? 'Submitted ' + fmtDate(featured.submitted_at) : 'Updated ' + fmtDate(featured.updated_at) }}</p><h2 id="feat" class="mt-1 font-serif text-xl font-bold">{{ featured.title }}</h2></div><StatusBadge :status="featured.status" /></div>
            <div class="mt-6"><StageTracker :stage="featured.stage" :status="featured.status" /></div>
            <div class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-lg px-4 py-3 text-sm" :class="action.test(featured.status) ? 'bg-warn-100' : 'bg-surface'"><p><strong>{{ action.test(featured.status) ? 'Action needed from you.' : 'No action needed from you.' }}</strong> {{ action.test(featured.status) ? 'Open the manuscript to see what to do next.' : notes[featured.status] ?? '' }}</p><Link :href="`/author/manuscripts/${featured.id}`" class="btn">View details</Link></div>
        </section>
        <section class="card p-0" aria-labelledby="mine">
            <div class="flex items-center justify-between p-6 pb-3">
                <h2 id="mine" class="text-lg font-bold">My submissions</h2>
                <div class="inline-flex overflow-hidden rounded-lg border border-line" role="group" aria-label="Filter submissions">
                    <button v-for="[k, l] in tabs" :key="k" type="button" class="px-3 py-1.5 text-sm font-semibold" :class="tab === k ? 'bg-brand-50 text-brand-700' : 'bg-white'" :aria-pressed="tab === k" @click="tab = k">{{ l }}</button>
                </div>
            </div>
            <DataTable :columns="cols" :rows="rows" caption="My submissions" empty="No submissions yet.">
                <template #cell-title="{ row }"><span class="font-semibold">{{ row.title || 'Untitled draft' }}</span></template>
                <template #cell-reference="{ row }">{{ row.reference ?? '—' }}</template>
                <template #cell-updated_at="{ row }">{{ fmtDate(row.updated_at) }}</template>
                <template #cell-status="{ row }"><StatusBadge :status="row.status" /></template>
                <template #cell-action="{ row }"><Link :href="row.resume_url ?? `/author/manuscripts/${row.id}`" class="font-bold text-brand-600">{{ row.resume_url ? "Resume" : "Open" }}<span class="sr-only"> {{ row.title || "Untitled draft" }}</span></Link></template>
            </DataTable>
        </section>
    </div>
</template>
