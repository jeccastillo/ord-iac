<script setup>
import { computed } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import PortalLayout from '../../Layouts/PortalLayout.vue';
import PageHeader from '../../Components/PageHeader.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import StageTracker from '../../Components/StageTracker.vue';
import FileDrop from '../../Components/FileDrop.vue';
import { fmtDate, authorsText } from '../../utils/format';

defineOptions({ layout: PortalLayout });
// Props per docs/ARCHITECTURE.md "Phase 3 props": manuscript{id,title,status,reference,stage,files[{id,kind,name,version,uploader,created_at,url}],checklist[{key,label,done,done_by,done_at}],language_editor,pages,authors[],reviewers_count}, issues[{id,label}], canPublish, notice
const props = defineProps({ manuscript: { type: Object, required: true }, issues: { type: Array, default: () => [] }, volumes: { type: Array, default: () => [] }, canPublish: { type: Boolean, default: false }, notice: { type: String, default: null } });
// Computed so each Inertia visit (POST then redirect back) refreshes the page instead of keeping the first props.
const m = computed(() => props.manuscript);
const base = computed(() => `/eic/copyediting/${m.value.id}`);
const files = computed(() => m.value.files ?? []);
const checklist = computed(() => m.value.checklist ?? []);
const published = computed(() => m.value.status === 'published');
const canToggle = computed(() => m.value.status === 'copyediting');
const today = new Date().toISOString().slice(0, 10);
const form = useForm({ issue_id: '', pages: m.value.pages ?? '', published_at: today, final_pdf: null });
const kindLabel = { identified: 'Revised manuscript', anonymized: 'Anonymized manuscript', response_matrix: 'Response to Reviewers matrix', revision: 'Revised manuscript', copyedited: 'Copyedited version', published_pdf: 'Final PDF' };
const fileTitle = (f) => `${kindLabel[f.kind] ?? f.kind}${f.version ? ` · v${f.version}` : ''}`;
const hints = { language_editing: 'Marked done by the assigned language editor', technical_formatting: 'Tables, figures, references (APA 7)', layout_compliance: 'Journal template, page numbers' };
const toggle = (item, e) => { const done = e.target.checked; router.post(`${base.value}/checklist`, { item: item.key, done }, { preserveScroll: true, onError: () => { e.target.checked = !done; } }); };
// The reason the button is disabled, shown next to it.
const blocker = computed(() => {
    if (published.value) return 'This article is already published.';
    if (!props.canPublish) return props.notice || 'Complete every validation item first.';
    if (!form.issue_id) return 'Choose an issue.';
    if (!form.pages.trim()) return 'Enter the page range.';
    if (!form.published_at) return 'Set a publish date.';
    if (!form.final_pdf) return 'Upload the final PDF.';
    return '';
});
const publish = () => !blocker.value && form.post(`${base.value}/publish`, { forceFormData: true, preserveScroll: true });
const volForm = useForm({ number: '', year: '' });
const issForm = useForm({ volume_id: '', number: '', year: '' });
const addVolume = () => volForm.post('/eic/volumes', { preserveScroll: true, onSuccess: () => volForm.reset() });
const addIssue = () => issForm.post('/eic/issues', { preserveScroll: true, onSuccess: () => issForm.reset() });
</script>

<template>
    <Head :title="`Publish · ${m.title}`" />
    <PageHeader title="Final validation & publish" :crumb="`Copyediting / ${m.reference ?? m.id}`"><StatusBadge :status="m.status" /></PageHeader>
    <div class="space-y-6 p-8">
        <section class="card" aria-labelledby="t">
            <h2 id="t" class="font-serif text-2xl font-bold">{{ m.title }}</h2>
            <p class="mt-2 text-sm text-muted">{{ authorsText(m.authors) || 'No authors recorded' }}<template v-if="m.language_editor"> · Language editor: {{ m.language_editor.name }}</template></p>
            <div class="mt-6"><StageTracker :stage="m.stage" :status="m.status" /></div>
        </section>
        <div class="grid gap-6 xl:grid-cols-[1fr_380px]">
            <div class="space-y-6">
                <section class="card" aria-labelledby="f" data-testid="publish-files"><h2 id="f" class="text-lg font-bold">Files</h2>
                    <ul class="mt-4 space-y-3">
                        <li v-for="f in files" :key="f.id" class="flex items-center justify-between gap-3 rounded-lg border border-line p-4"><div class="min-w-0"><p class="truncate text-sm font-bold">{{ fileTitle(f) }}</p><p class="truncate text-xs text-muted">{{ f.name }} · {{ f.uploader }} · {{ fmtDate(f.created_at) }}</p></div><a :href="f.url" class="btn shrink-0" :aria-label="`Download ${f.name}`">Download</a></li>
                        <li v-if="!files.length" class="text-sm text-muted">No files yet.</li>
                    </ul>
                </section>
                <section class="card" aria-labelledby="v" data-testid="publish-checklist"><h2 id="v" class="text-lg font-bold">Validation checklist</h2>
                    <ul class="mt-4 divide-y divide-line">
                        <li v-for="c in checklist" :key="c.key" class="flex items-center gap-3 py-3">
                            <input :id="`chk-${c.key}`" type="checkbox" class="h-4 w-4 shrink-0" :checked="c.done" :disabled="c.key === 'language_editing' || !canToggle" :data-testid="`checklist-${c.key}`" @change="toggle(c, $event)" />
                            <label :for="`chk-${c.key}`" class="min-w-0 flex-1"><span class="block text-sm font-bold">{{ c.label }}</span><span class="block text-xs text-muted">{{ hints[c.key] }}</span></label>
                            <span v-if="c.done" class="rounded-full bg-ok-100 px-2.5 py-0.5 text-xs font-semibold text-ok-700">Done<template v-if="c.done_by"> · {{ c.done_by }}</template></span>
                            <span v-else class="rounded-full bg-warn-100 px-2.5 py-0.5 text-xs font-semibold text-warn-700">In progress</span>
                        </li>
                    </ul>
                </section>
            </div>
            <div class="space-y-6">
                <form class="card space-y-4" aria-labelledby="p" data-testid="publish-form" @submit.prevent="publish"><h2 id="p" class="text-lg font-bold">Publication</h2>
                    <div><label for="issue_id" class="label">Issue</label><select id="issue_id" v-model="form.issue_id" class="field" :disabled="published"><option value="" disabled>Choose an issue</option><option v-for="i in issues" :key="i.id" :value="i.id">{{ i.label }}</option></select><p v-if="form.errors.issue_id" class="err" role="alert">{{ form.errors.issue_id }}</p></div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label for="pages" class="label">Pages</label><input id="pages" v-model="form.pages" class="field" maxlength="50" placeholder="1-18" :disabled="published" /><p v-if="form.errors.pages" class="err" role="alert">{{ form.errors.pages }}</p></div>
                        <div><label for="published_at" class="label">Publish date</label><input id="published_at" v-model="form.published_at" type="date" class="field" :disabled="published" /><p v-if="form.errors.published_at" class="err" role="alert">{{ form.errors.published_at }}</p></div>
                    </div>
                    <FileDrop id="final_pdf" v-model="form.final_pdf" label="Final PDF" hint="Required. The public article PDF (max 20 MB)." accept=".pdf" :error="form.errors.final_pdf" />
                    <div class="rounded-lg bg-surface p-4 text-sm"><p class="font-bold">Automatic notice</p><p class="mt-1 text-muted">The submitting author, co-authors with accounts and the reviewers who completed a review each get a neutral "Article published" notification with the public link.</p></div>
                    <button class="btn btn-primary w-full py-3" :disabled="!!blocker || form.processing" aria-describedby="publish-reason" data-testid="publish-submit">Publish and notify</button>
                    <p v-if="blocker" id="publish-reason" class="text-sm text-muted" data-testid="publish-reason">{{ blocker }}</p>
                </form>
                <details v-if="!published" class="card" data-testid="new-issue">
                    <summary class="cursor-pointer text-sm font-bold">New issue</summary>
                    <form class="mt-4 space-y-3" @submit.prevent="addVolume"><p class="text-sm font-semibold">New volume</p>
                        <div class="grid grid-cols-2 gap-3"><div><label for="vol-number" class="label">Number</label><input id="vol-number" v-model="volForm.number" type="number" min="1" class="field" required /><p v-if="volForm.errors.number" class="err" role="alert">{{ volForm.errors.number }}</p></div><div><label for="vol-year" class="label">Year</label><input id="vol-year" v-model="volForm.year" type="number" class="field" required /><p v-if="volForm.errors.year" class="err" role="alert">{{ volForm.errors.year }}</p></div></div>
                        <button class="btn" :disabled="volForm.processing">Add volume</button>
                    </form>
                    <form class="mt-5 space-y-3 border-t border-line pt-4" @submit.prevent="addIssue"><p class="text-sm font-semibold">New issue</p>
                        <div class="grid grid-cols-3 gap-3"><div><label for="iss-volume" class="label">Volume</label><select id="iss-volume" v-model="issForm.volume_id" class="field" required><option value="" disabled>Choose a volume</option><option v-for="v in volumes" :key="v.id" :value="v.id">Vol. {{ v.number }} ({{ v.year }})</option></select><p v-if="issForm.errors.volume_id" class="err" role="alert">{{ issForm.errors.volume_id }}</p></div><div><label for="iss-number" class="label">Number</label><input id="iss-number" v-model="issForm.number" type="number" min="1" class="field" required /><p v-if="issForm.errors.number" class="err" role="alert">{{ issForm.errors.number }}</p></div><div><label for="iss-year" class="label">Year</label><input id="iss-year" v-model="issForm.year" type="number" class="field" required /><p v-if="issForm.errors.year" class="err" role="alert">{{ issForm.errors.year }}</p></div></div>
                        <button class="btn" :disabled="issForm.processing">Add issue</button>
                    </form>
                </details>
            </div>
        </div>
    </div>
</template>
