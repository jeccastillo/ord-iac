<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import PortalLayout from '../../Layouts/PortalLayout.vue';
import PageHeader from '../../Components/PageHeader.vue';
import MetricCards from '../../Components/MetricCards.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import DataTable from '../../Components/DataTable.vue';
import { fmtDate } from '../../utils/format';

defineOptions({ layout: PortalLayout });
const props = defineProps({ assignments: { type: Array, default: () => [] }, metrics: { type: Object, default: () => ({}) } });
// assigned/completed come from the props; active = assigned - completed. Average turnaround needs metrics.average_turnaround_days (Developer request) and is shown only when present.
const cards = computed(() => {
    const m = props.metrics ?? {};
    const out = [{ label: 'Total manuscripts assigned', value: m.assigned ?? 0 }, { label: 'Reviews completed', value: m.completed ?? 0 }];
    if (m.average_turnaround_days != null) out.push({ label: 'Average turnaround', value: `${m.average_turnaround_days} days` });
    out.push({ label: 'Active assignments', value: (m.assigned ?? 0) - (m.completed ?? 0) });
    return out;
});
const cols = [{ key: 'title', label: 'Manuscript' }, { key: 'due_at', label: 'Due' }, { key: 'status', label: 'Status' }, { key: 'action', label: '' }];
</script>

<template>
    <PageHeader title="Reviewer dashboard" crumb="My reviews" />
    <div class="space-y-6 p-8">
        <MetricCards :items="cards" />
        <section class="card p-0">
            <DataTable :columns="cols" :rows="assignments" caption="My review assignments" empty="No review assignments.">
                <template #cell-title="{ row }"><span class="font-semibold">{{ row.title }}</span></template>
                <template #cell-due_at="{ row }">{{ fmtDate(row.due_at) }}</template>
                <template #cell-status="{ row }"><StatusBadge :status="row.status" /></template>
                <template #cell-action="{ row }"><Link :href="`/reviewer/assignments/${row.id}`" class="font-bold text-brand-600">{{ /completed|submitted/.test(row.status) ? 'View' : 'Review' }}<span class="sr-only"> {{ row.title }}</span></Link></template>
            </DataTable>
        </section>
    </div>
</template>
