<script setup>
import { Link } from '@inertiajs/vue3';
import PortalLayout from '../../Layouts/PortalLayout.vue';
import PageHeader from '../../Components/PageHeader.vue';
import MetricCards from '../../Components/MetricCards.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import DataTable from '../../Components/DataTable.vue';
import { fmtDate } from '../../utils/format';

defineOptions({ layout: PortalLayout });
defineProps({ items: { type: Array, default: () => [] }, metrics: { type: Object, default: () => ({}) } });
const cols = [{ key: 'title', label: 'Manuscript' }, { key: 'submitted_at', label: 'Submitted' }, { key: 'status', label: 'Status' }, { key: 'action', label: '' }];
</script>

<template>
    <PageHeader title="Desk review queue" crumb="Editor-in-Chief" />
    <div class="space-y-6 p-8">
        <MetricCards :items="metrics" />
        <section class="card p-0">
            <DataTable :columns="cols" :rows="items" caption="Manuscripts awaiting action" empty="The queue is empty.">
                <template #cell-title="{ row }"><span class="font-semibold">{{ row.title }}</span></template>
                <template #cell-submitted_at="{ row }">{{ fmtDate(row.submitted_at) }}</template>
                <template #cell-status="{ row }"><StatusBadge :status="row.status" /></template>
                <template #cell-action="{ row }"><Link :href="`/eic/manuscripts/${row.id}`" class="font-bold text-brand-600">Open<span class="sr-only"> {{ row.title }}</span></Link></template>
            </DataTable>
        </section>
    </div>
</template>
