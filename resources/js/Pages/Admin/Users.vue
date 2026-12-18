<script setup>
import { computed, reactive } from 'vue';
import { router } from '@inertiajs/vue3';
import PortalLayout from '../../Layouts/PortalLayout.vue';
import PageHeader from '../../Components/PageHeader.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import DataTable from '../../Components/DataTable.vue';
import Pagination from '../../Components/Pagination.vue';

defineOptions({ layout: PortalLayout });
// Assumed: users = Laravel paginator {data[{id,name,email,roles[],affiliation?,login?,status?}],links[]}; filters?{q}
const props = defineProps({ users: { type: [Object, Array], required: true }, filters: { type: Object, default: () => ({}) } });
const rows = () => props.users.data ?? props.users;
const f = reactive({ q: props.filters?.q ?? '' });
const role = computed(() => props.filters?.role ?? '');
const roleTabs = [['', 'All'], ['author', 'Authors'], ['reviewer', 'Reviewers'], ['pi', 'PIs'], ['eic', 'EIC'], ['research_admin', 'Admins']];
const go = (r) => router.get('/admin/users', { q: f.q || undefined, role: r || undefined }, { preserveState: true });
const search = () => go(role.value);
const allCols = [{ key: 'name', label: 'Name' }, { key: 'roles', label: 'Roles' }, { key: 'affiliation', label: 'Affiliation' }, { key: 'login', label: 'Login' }, { key: 'status', label: 'Status' }];
const roleName = (r) => { const s = (r.slug ?? r.name ?? r).toString(); return ['pi', 'eic'].includes(s) ? s.toUpperCase() : s.replace(/_/g, ' '); };
const cols = () => allCols.filter((c) => !['affiliation', 'login'].includes(c.key) || rows().some((r) => r[c.key]));
</script>

<template>
    <PageHeader title="Users" crumb="Admin database" />
    <div class="p-8">
        <section class="card p-0">
            <form role="search" class="flex flex-wrap gap-3 p-6 pb-3" @submit.prevent="search"><label for="uq" class="sr-only">Search name or email</label><input id="uq" v-model="f.q" type="search" class="field max-w-md" placeholder="Search name or email" /><button class="btn">Search</button>
                <div class="ml-auto inline-flex overflow-hidden rounded-lg border border-line" role="group" aria-label="Filter by role"><button v-for="[v, l] in roleTabs" :key="v" type="button" class="px-3 py-1.5 text-sm font-semibold" :class="role === v ? 'bg-brand-50 text-brand-700' : 'bg-white'" :aria-pressed="role === v" @click="go(v)">{{ l }}</button></div></form>
            <DataTable :columns="cols()" :rows="rows()" caption="Users" empty="No users found.">
                <template #cell-name="{ row }"><p class="font-semibold">{{ row.name }}</p><p class="text-xs text-muted">{{ row.email }}</p></template>
                <template #cell-roles="{ row }"><span v-for="r in row.roles ?? []" :key="roleName(r)" class="mr-1 inline-block rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-700 first-letter:uppercase">{{ roleName(r) }}</span></template>
                <template #cell-status="{ row }"><StatusBadge :status="row.status ?? 'active'" /></template>
            </DataTable>
            <div class="px-6"><Pagination :links="users.links ?? []" /></div>
        </section>
    </div>
</template>
