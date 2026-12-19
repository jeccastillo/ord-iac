<script setup>
import { computed } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import PortalLayout from '../../Layouts/PortalLayout.vue';
import PageHeader from '../../Components/PageHeader.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import FileDrop from '../../Components/FileDrop.vue';
import { fmtDate } from '../../utils/format';

defineOptions({ layout: PortalLayout });
// Props per docs/ARCHITECTURE.md "Phase 3 props": manuscript{id,title,status,reference}, files[{id,kind,name,version,uploader,created_at,url}], checklist[{key,label,done,done_by,done_at}]
const props = defineProps({ manuscript: { type: Object, required: true }, files: { type: Array, default: () => [] }, checklist: { type: Array, default: () => [] } });
const m = computed(() => props.manuscript);
const base = computed(() => `/copyeditor/manuscripts/${m.value.id}`);
const editing = computed(() => m.value.status === 'copyediting');
const langDone = computed(() => props.checklist.find((c) => c.key === 'language_editing')?.done ?? false);
const form = useForm({ file: null });
const upload = () => form.post(`${base.value}/upload`, { forceFormData: true, preserveScroll: true, onSuccess: () => form.reset() });
const markDone = () => router.post(`${base.value}/language-done`, {}, { preserveScroll: true });
const kindLabel = { identified: 'Manuscript', response_matrix: 'Response to Reviewers matrix', revision: 'Revised manuscript', copyedited: 'Copyedited version' };
</script>

<template>
    <Head :title="`Copyediting · ${m.title}`" />
    <PageHeader title="Language editing" :crumb="`Copyediting / ${m.reference ?? m.id}`"><StatusBadge :status="m.status" /></PageHeader>
    <div class="space-y-6 p-8">
        <section class="card" aria-labelledby="t"><h2 id="t" class="font-serif text-2xl font-bold">{{ m.title }}</h2></section>
        <div class="grid gap-6 xl:grid-cols-[1fr_380px]">
            <section class="card" aria-labelledby="f" data-testid="copyeditor-files"><h2 id="f" class="text-lg font-bold">Files</h2>
                <ul class="mt-4 space-y-3">
                    <li v-for="f in files" :key="f.id" class="flex items-center justify-between gap-3 rounded-lg border border-line p-4"><div class="min-w-0"><p class="truncate text-sm font-bold">{{ kindLabel[f.kind] ?? f.kind }}<template v-if="f.version"> · v{{ f.version }}</template></p><p class="truncate text-xs text-muted">{{ f.name }} · {{ f.uploader }} · {{ fmtDate(f.created_at) }}</p></div><a :href="f.url" class="btn shrink-0" :aria-label="`Download ${f.name}`">Download</a></li>
                    <li v-if="!files.length" class="text-sm text-muted">No files available.</li>
                </ul>
            </section>
            <div class="space-y-6">
                <form class="card space-y-4" aria-labelledby="u" data-testid="copyeditor-upload" @submit.prevent="upload"><h2 id="u" class="text-lg font-bold">Copyedited version</h2>
                    <FileDrop id="copyedited_file" v-model="form.file" label="Upload copyedited file" hint="Word or PDF, up to 10 MB." accept=".docx,.pdf" :error="form.errors.file" />
                    <button class="btn btn-primary w-full py-3" :disabled="!form.file || !editing || form.processing">Upload</button>
                    <p v-if="!editing" class="text-sm text-muted">Uploads are open only while the manuscript is in copyediting.</p>
                </form>
                <section class="card space-y-3" aria-labelledby="d"><h2 id="d" class="text-lg font-bold">Language editing</h2>
                    <p v-if="langDone" class="rounded-lg bg-ok-100 px-3 py-2 text-sm font-semibold text-ok-700" role="status" data-testid="language-done-badge">Language editing marked done.</p>
                    <button type="button" class="btn btn-primary w-full py-3" :disabled="langDone || !editing" data-testid="language-done" @click="markDone">Mark language editing done</button>
                </section>
            </div>
        </div>
    </div>
</template>
