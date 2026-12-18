<script setup>
import PortalLayout from '../../Layouts/PortalLayout.vue';
import PageHeader from '../../Components/PageHeader.vue';
import DataTable from '../../Components/DataTable.vue';
import Pagination from '../../Components/Pagination.vue';
import { fmtDate } from '../../utils/format';

defineOptions({ layout: PortalLayout });
// Assumed: activities = paginator {data[{id,user_name?,action|description,created_at}],links[]}
const props = defineProps({ activities: { type: [Object, Array], required: true } });
const rows = () => props.activities.data ?? props.activities;
const cols = [{ key: 'created_at', label: 'When' }, { key: 'user_name', label: 'User' }, { key: 'description', label: 'Action' }];
const when = (d) => fmtDate(d, { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });
</script>

<template>
    <PageHeader title="Activity log" crumb="Admin database" />
    <div class="p-8">
        <section class="card p-0">
            <DataTable :columns="cols" :rows="rows()" caption="Activity log" empty="No activity recorded.">
                <template #cell-created_at="{ row }">{{ when(row.created_at) }}</template>
                <template #cell-user_name="{ row }"><span class="font-semibold">{{ row.user_name ?? row.user?.name ?? 'System' }}</span></template>
                <template #cell-description="{ row }">{{ row.description ?? (row.action ?? '').replace(/_/g, ' ') }}</template>
            </DataTable>
            <div class="px-6"><Pagination :links="activities.links ?? []" /></div>
        </section>
    </div>
</template>
