<script setup>
import { Link } from '@inertiajs/vue3';
import PortalLayout from '../../Layouts/PortalLayout.vue';
import PageHeader from '../../Components/PageHeader.vue';
import MetricCards from '../../Components/MetricCards.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import DataTable from '../../Components/DataTable.vue';
import { fmtDate } from '../../utils/format';

defineOptions({ layout: PortalLayout });
// Props per docs/ARCHITECTURE.md "Phase 3 props": items[{id,title,status,reference,accepted_at}], metrics{assigned,in_copyediting,ready}
defineProps({ items: { type: Array, default: () => [] }, metrics: { type: Object, default: () => ({}) } });
const cols = [{ key: 'title', label: 'Manuscript' }, { key: 'accepted_at', label: 'Accepted' }, { key: 'status', label: 'Status' }, { key: 'action', label: '' }];
</script>

<template>
    <PageHeader title="Copyediting" crumb="Language editor" />
    <div class="space-y-6 p-8">
        <MetricCards :items="metrics" />
        <section class="card p-0" data-testid="copyeditor-queue">
            <DataTable :columns="cols" :rows="items" caption="Manuscripts assigned to you" empty="No manuscripts are assigned to you yet.">
                <template #cell-title="{ row }"><span class="font-semibold">{{ row.title }}</span><span v-if="row.reference" class="block text-xs text-muted">{{ row.reference }}</span></template>
                <template #cell-accepted_at="{ row }">{{ fmtDate(row.accepted_at) }}</template>
                <template #cell-status="{ row }"><StatusBadge :status="row.status" /></template>
                <template #cell-action="{ row }"><Link :href="`/copyeditor/manuscripts/${row.id}`" class="font-bold text-brand-600">Open<span class="sr-only"> {{ row.title }}</span></Link></template>
            </DataTable>
        </section>
    </div>
</template>
