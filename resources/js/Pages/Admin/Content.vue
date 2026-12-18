<script setup>
import { reactive } from 'vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import PortalLayout from '../../Layouts/PortalLayout.vue';
import PageHeader from '../../Components/PageHeader.vue';
import Tabs from '../../Components/Tabs.vue';
import DataTable from '../../Components/DataTable.vue';
import { fmtDate } from '../../utils/format';

defineOptions({ layout: PortalLayout });
// Props per docs/ARCHITECTURE.md: pages[{id,title,slug,updated_at}], news[{id,title,published_at}], activities[{id,title,updated_at}], issues[{id,label,year,articles_count}], volumes[{id,number,year}]
defineProps({ pages: { type: Array, default: () => [] }, news: { type: Array, default: () => [] }, activities: { type: Array, default: () => [] }, issues: { type: Array, default: () => [] }, volumes: { type: Array, default: () => [] } });
const tabs = [{ id: 'pages', label: 'Pages' }, { id: 'news', label: 'News' }, { id: 'activities', label: 'Activities' }, { id: 'issues', label: 'Issues' }];
const cols = { pages: [{ key: 'title', label: 'Title' }, { key: 'slug', label: 'Slug' }, { key: 'updated_at', label: 'Updated' }, { key: 'action', label: '' }], news: [{ key: 'title', label: 'Title' }, { key: 'published_at', label: 'Published' }, { key: 'action', label: '' }], activities: [{ key: 'title', label: 'Title' }, { key: 'updated_at', label: 'Updated' }, { key: 'action', label: '' }], issues: [{ key: 'label', label: 'Issue' }, { key: 'year', label: 'Year' }, { key: 'articles_count', label: 'Articles' }, { key: 'action', label: '' }] };
const remove = (kind, row) => window.confirm(`Delete "${row.title}"? This cannot be undone.`) && router.delete(`/admin/${kind}/${row.id}`, { preserveScroll: true });
const vol = useForm({ number: '', year: '' });
const iss = useForm({ volume_id: '', number: '', year: '' });
const addVolume = () => vol.post('/admin/volumes', { preserveScroll: true, onSuccess: () => vol.reset() });
const addIssue = () => iss.post('/admin/issues', { preserveScroll: true, onSuccess: () => iss.reset() });
const editing = reactive({});
const startEdit = (i) => { editing[i.id] = useForm({ number: i.label.match(/No\.\s*(\d+)/)?.[1] ?? '', year: i.year }); };
const saveIssue = (i) => editing[i.id].put(`/admin/issues/${i.id}`, { preserveScroll: true, onSuccess: () => delete editing[i.id] });
</script>

<template>
    <PageHeader title="Content" crumb="Research Office Admin" />
    <div class="p-8">
        <Tabs id="content" label="Content type" :tabs="tabs">
            <template v-for="k in ['pages', 'news', 'activities']" #[k] :key="k">
                <section class="card p-0" :data-testid="`content-${k}`">
                    <div class="flex justify-end border-b border-line p-4"><Link :href="`/admin/${k}`" class="btn btn-primary" :data-testid="`new-${k}`">New {{ k === 'news' ? 'news item' : k === 'pages' ? 'page' : 'activity' }}</Link></div>
                    <DataTable :columns="cols[k]" :rows="({ pages, news, activities })[k]" :caption="`${k} list`" empty="Nothing here yet.">
                        <template #cell-updated_at="{ row }">{{ fmtDate(row.updated_at) }}</template>
                        <template #cell-published_at="{ row }">{{ row.published_at ? fmtDate(row.published_at) : 'Draft' }}</template>
                        <template #cell-action="{ row }"><span class="flex justify-end gap-3"><Link :href="`/admin/${k}/${row.id}`" class="font-bold text-brand-600">Edit<span class="sr-only"> {{ row.title }}</span></Link><button type="button" class="font-bold text-bad-700" :data-testid="`delete-${k}-${row.id}`" @click="remove(k, row)">Delete<span class="sr-only"> {{ row.title }}</span></button></span></template>
                    </DataTable>
                </section>
            </template>
            <template #issues>
                <div class="grid gap-6 lg:grid-cols-[1fr_320px]" data-testid="content-issues">
                    <section class="card p-0">
                        <DataTable :columns="cols.issues" :rows="issues" caption="Issues" empty="No issues yet.">
                            <template #cell-year="{ row }"><template v-if="editing[row.id]"><label :for="`iy-${row.id}`" class="sr-only">Year</label><input :id="`iy-${row.id}`" v-model="editing[row.id].year" type="number" class="field w-24 py-1.5" /></template><template v-else>{{ row.year }}</template></template>
                            <template #cell-action="{ row }"><span class="flex justify-end gap-3">
                                <template v-if="editing[row.id]"><label :for="`in-${row.id}`" class="sr-only">Number</label><input :id="`in-${row.id}`" v-model="editing[row.id].number" type="number" min="1" class="field w-20 py-1.5" /><button type="button" class="font-bold text-brand-600" @click="saveIssue(row)">Save<span class="sr-only"> {{ row.label }}</span></button><button type="button" class="font-semibold" @click="delete editing[row.id]">Cancel</button></template>
                                <button v-else type="button" class="font-bold text-brand-600" @click="startEdit(row)">Edit<span class="sr-only"> {{ row.label }}</span></button>
                            </span><p v-if="editing[row.id]?.errors.number || editing[row.id]?.errors.year" class="err text-right" role="alert">{{ editing[row.id].errors.number || editing[row.id].errors.year }}</p></template>
                        </DataTable>
                    </section>
                    <div class="space-y-6">
                        <form class="card space-y-3" aria-labelledby="nv" @submit.prevent="addVolume"><h2 id="nv" class="text-lg font-bold">New volume</h2>
                            <div><label for="nv-number" class="label">Number</label><input id="nv-number" v-model="vol.number" type="number" min="1" class="field" required /><p v-if="vol.errors.number" class="err" role="alert">{{ vol.errors.number }}</p></div>
                            <div><label for="nv-year" class="label">Year</label><input id="nv-year" v-model="vol.year" type="number" class="field" required /><p v-if="vol.errors.year" class="err" role="alert">{{ vol.errors.year }}</p></div>
                            <button class="btn btn-primary" :disabled="vol.processing">Add volume</button>
                        </form>
                        <form class="card space-y-3" aria-labelledby="ni" @submit.prevent="addIssue"><h2 id="ni" class="text-lg font-bold">New issue</h2>
                            <div><label for="ni-volume" class="label">Volume</label><select id="ni-volume" v-model="iss.volume_id" class="field" required><option value="" disabled>Choose a volume</option><option v-for="v in volumes" :key="v.id" :value="v.id">Vol. {{ v.number }} ({{ v.year }})</option></select><p v-if="iss.errors.volume_id" class="err" role="alert">{{ iss.errors.volume_id }}</p></div>
                            <div><label for="ni-number" class="label">Number</label><input id="ni-number" v-model="iss.number" type="number" min="1" class="field" required /><p v-if="iss.errors.number" class="err" role="alert">{{ iss.errors.number }}</p></div>
                            <div><label for="ni-year" class="label">Year</label><input id="ni-year" v-model="iss.year" type="number" class="field" required /><p v-if="iss.errors.year" class="err" role="alert">{{ iss.errors.year }}</p></div>
                            <button class="btn btn-primary" :disabled="iss.processing">Add issue</button>
                        </form>
                    </div>
                </div>
            </template>
        </Tabs>
    </div>
</template>
