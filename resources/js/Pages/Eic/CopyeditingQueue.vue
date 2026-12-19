<script setup>
import { reactive } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import PortalLayout from '../../Layouts/PortalLayout.vue';
import PageHeader from '../../Components/PageHeader.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import DataTable from '../../Components/DataTable.vue';
import { fmtDate } from '../../utils/format';

defineOptions({ layout: PortalLayout });
// Props per docs/ARCHITECTURE.md "Phase 3 props": items[{id,title,status,reference,accepted_at,language_editor_name|null}], editors[{id,name}]
const props = defineProps({ items: { type: Array, default: () => [] }, editors: { type: Array, default: () => [] } });
const cols = [{ key: 'title', label: 'Manuscript' }, { key: 'accepted_at', label: 'Accepted' }, { key: 'status', label: 'Status' }, { key: 'editor', label: 'Language editor' }, { key: 'action', label: '' }];
const chosen = reactive({});
const assign = (row) => chosen[row.id] && router.post(`/eic/copyediting/${row.id}/assign`, { language_editor_id: chosen[row.id] }, { preserveScroll: true });
</script>

<template>
    <PageHeader title="Copyediting and publication" crumb="Editor-in-Chief" />
    <div class="space-y-6 p-8">
        <section class="card p-0" data-testid="copyediting-queue">
            <DataTable :columns="cols" :rows="items" caption="Accepted manuscripts in copyediting and publication" empty="No accepted manuscripts yet.">
                <template #cell-title="{ row }"><span class="font-semibold">{{ row.title }}</span><span v-if="row.reference" class="block text-xs text-muted">{{ row.reference }}</span></template>
                <template #cell-accepted_at="{ row }">{{ fmtDate(row.accepted_at) }}</template>
                <template #cell-status="{ row }"><StatusBadge :status="row.status" /></template>
                <template #cell-editor="{ row }">
                    <span v-if="row.language_editor_name">{{ row.language_editor_name }}</span>
                    <form v-else-if="row.status === 'accepted'" class="flex items-center gap-2" @submit.prevent="assign(row)">
                        <label :for="`le-${row.id}`" class="sr-only">Language editor for {{ row.title }}</label>
                        <select :id="`le-${row.id}`" v-model="chosen[row.id]" class="field w-48 py-1.5" :data-testid="`assign-editor-${row.id}`"><option :value="undefined" disabled>Choose editor</option><option v-for="e in editors" :key="e.id" :value="e.id">{{ e.name }}</option></select>
                        <button class="btn" :disabled="!chosen[row.id]" :data-testid="`assign-submit-${row.id}`">Assign</button>
                    </form>
                    <span v-else class="text-muted">—</span>
                </template>
                <template #cell-action="{ row }"><Link :href="`/eic/copyediting/${row.id}`" class="font-bold text-brand-600">Open<span class="sr-only"> {{ row.title }}</span></Link></template>
            </DataTable>
        </section>
    </div>
</template>
