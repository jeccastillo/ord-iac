<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import PortalLayout from '../../Layouts/PortalLayout.vue';
import PageHeader from '../../Components/PageHeader.vue';
import FileDrop from '../../Components/FileDrop.vue';
import ManuscriptFields from '../../Components/ManuscriptFields.vue';

defineOptions({ layout: PortalLayout });
// Contract: docs/ARCHITECTURE.md "Phase 2: drafts and article type".
const props = defineProps({ subjectAreas: { type: Array, default: () => [] }, articleTypes: { type: Array, default: () => [] }, draft: { type: Object, default: null } });
const d = props.draft ?? {};
const form = useForm({
    draft_id: d.id ?? null, title: d.title ?? '', abstract: d.abstract ?? '', keywords: [...(d.keywords ?? [])], subject_area: d.subject_area ?? '',
    article_type: d.article_type ?? '', coauthors: (d.coauthors ?? []).map((a) => ({ name: a.name ?? '', affiliation: a.affiliation ?? '', email: a.email ?? '' })),
    file_anonymized: null, file_identified: null,
});
const step = ref(1);
const original = ref(false);
const anonymized = ref(false);
const fileErrors = ref({});
const savedMsg = ref('');
const fields = ref(null);
const panel = ref(null);
const labels = ['Manuscript details', 'Files', 'Review & submit'];
const existing = (kind) => (props.draft?.files ?? []).find((f) => f.kind === kind)?.name;
const typeLabel = computed(() => props.articleTypes.find((t) => t.value === form.article_type)?.label ?? form.article_type);
const flash = computed(() => usePage().props.flash?.success);

// A saved draft redirects back here with ?draft=id: keep the typed values, just adopt the new id.
watch(() => props.draft?.id, (id) => { if (id) form.draft_id = id; });

const go = async (n) => { step.value = n; await nextTick(); panel.value?.focus(); };
const panelValid = () => {
    fields.value?.checkKeywords?.();
    const root = document.querySelector('[data-testid^="wizard-step-"]');
    return [...root.querySelectorAll('input, select, textarea')].filter((el) => el.type !== 'file').every((el) => el.reportValidity());
};
const next = () => {
    if (!panelValid()) return;
    if (step.value === 2) {
        fileErrors.value = {};
        for (const k of ['anonymized', 'identified']) if (!form['file_' + k] && !existing(k)) fileErrors.value['file_' + k] = 'Please choose a file.';
        if (Object.keys(fileErrors.value).length) return;
    }
    go(step.value + 1);
};
const submit = () => form.post('/author/manuscripts', {
    forceFormData: true,
    onError: (errs) => go(Object.keys(errs).some((k) => /^(title|abstract|keywords|subject_area|article_type|coauthors)/.test(k)) ? 1 : 2),
});
const saveDraft = () => form.post(form.draft_id ? `/author/manuscripts/${form.draft_id}/draft` : '/author/manuscripts/drafts', {
    forceFormData: true, preserveScroll: true, preserveState: true,
    onSuccess: () => { savedMsg.value = 'Draft saved.'; setTimeout(() => (savedMsg.value = ''), 4000); },
});
</script>

<template>
    <Head title="New submission" />
    <PageHeader title="New manuscript submission" crumb="Author dashboard / New submission">
        <button type="button" class="btn" :disabled="form.processing" @click="saveDraft">Save draft</button>
    </PageHeader>
    <p class="sr-only" role="status">{{ savedMsg || flash }}</p>
    <p v-if="savedMsg || flash" class="mx-8 mt-6 rounded-lg bg-ok-100 px-4 py-3 text-sm font-semibold text-ok-700">{{ savedMsg || flash }}</p>
    <form class="space-y-6 p-8" novalidate @submit.prevent="step === 3 ? submit() : next()">
        <nav aria-label="Submission steps" class="card">
            <ol class="flex items-center">
                <template v-for="(l, i) in labels" :key="l">
                    <li class="flex items-center gap-3" :aria-current="step === i + 1 ? 'step' : undefined">
                        <span class="flex h-7 w-7 items-center justify-center rounded-full border-2 text-xs font-bold" :class="step >= i + 1 ? 'border-brand-600 bg-brand-600 text-white' : 'border-line bg-white text-slate-600'">{{ i + 1 }}</span>
                        <span class="text-sm" :class="step === i + 1 ? 'font-bold text-ink' : 'text-slate-600'">{{ l }}</span>
                    </li>
                    <li v-if="i < 2" class="mx-4 h-0.5 flex-1" :class="step > i + 1 ? 'bg-brand-600' : 'bg-line'" aria-hidden="true"></li>
                </template>
            </ol>
        </nav>

        <section v-if="step === 1" ref="panel" tabindex="-1" data-testid="wizard-step-1" aria-labelledby="h1" class="space-y-6 outline-none">
            <h2 id="h1" class="sr-only">Step 1: Manuscript details</h2>
            <ManuscriptFields ref="fields" :form="form" :subject-areas="subjectAreas" :article-types="articleTypes" />
            <div class="flex justify-end"><button class="btn btn-primary px-6 py-3">Continue to files</button></div>
        </section>

        <section v-else-if="step === 2" ref="panel" tabindex="-1" data-testid="wizard-step-2" aria-labelledby="h2" class="grid gap-6 outline-none xl:grid-cols-[1fr_340px]">
            <h2 id="h2" class="sr-only">Step 2: Files</h2>
            <ManuscriptFields ref="fields" :form="form" :subject-areas="subjectAreas" :article-types="articleTypes" />
            <div class="space-y-6">
                <div class="card space-y-5">
                    <h3 class="text-lg font-bold">Files</h3>
                    <FileDrop id="file_anonymized" v-model="form.file_anonymized" label="1. Manuscript without author details" hint="The only file reviewers see." accept=".docx,.pdf" :existing-name="existing('anonymized')" :error="fileErrors.file_anonymized || form.errors.file_anonymized" />
                    <FileDrop id="file_identified" v-model="form.file_identified" label="2. Manuscript with author details" hint="Only the Editor-in-Chief can open this." accept=".docx,.pdf" :existing-name="existing('identified')" :error="fileErrors.file_identified || form.errors.file_identified" />
                </div>
                <div class="card space-y-3">
                    <label class="flex gap-2 text-sm"><input v-model="original" type="checkbox" class="mt-0.5 h-4 w-4" required /> This work is original and not under review elsewhere.</label>
                    <label class="flex gap-2 text-sm"><input v-model="anonymized" type="checkbox" class="mt-0.5 h-4 w-4" required /> I removed all author names from File 1.</label>
                    <button class="btn btn-primary w-full py-3">Continue to review &amp; submit</button>
                    <button type="button" class="btn w-full" @click="go(1)">Back</button>
                </div>
            </div>
        </section>

        <section v-else ref="panel" tabindex="-1" data-testid="wizard-step-3" aria-labelledby="h3" class="space-y-6 outline-none">
            <h2 id="h3" class="text-xl font-bold">Review &amp; submit</h2>
            <div class="card space-y-4">
                <div class="flex items-center justify-between"><h3 class="text-lg font-bold">Manuscript details</h3><button type="button" class="font-bold text-brand-600" @click="go(1)">Edit<span class="sr-only"> details</span></button></div>
                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    <div class="sm:col-span-2"><dt class="text-muted">Title</dt><dd class="font-semibold">{{ form.title }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-muted">Abstract</dt><dd class="whitespace-pre-line">{{ form.abstract }}</dd></div>
                    <div><dt class="text-muted">Keywords</dt><dd>{{ form.keywords.join(', ') }}</dd></div>
                    <div><dt class="text-muted">Subject area</dt><dd>{{ form.subject_area }}</dd></div>
                    <div><dt class="text-muted">Article type</dt><dd>{{ typeLabel }}</dd></div>
                    <div><dt class="text-muted">Co-authors</dt><dd>{{ form.coauthors.map((a) => a.name).join(', ') || 'None' }}</dd></div>
                </dl>
            </div>
            <div class="card space-y-3">
                <div class="flex items-center justify-between"><h3 class="text-lg font-bold">Files</h3><button type="button" class="font-bold text-brand-600" @click="go(2)">Edit<span class="sr-only"> files</span></button></div>
                <p class="text-sm"><span class="text-muted">Without author details:</span> {{ form.file_anonymized?.name ?? existing('anonymized') }}</p>
                <p class="text-sm"><span class="text-muted">With author details:</span> {{ form.file_identified?.name ?? existing('identified') }}</p>
                <p v-for="(m, k) in form.errors" :key="k" class="err" role="alert">{{ m }}</p>
            </div>
            <div class="flex justify-between"><button type="button" class="btn px-6 py-3" @click="go(2)">Back</button><button class="btn btn-primary px-6 py-3" :disabled="form.processing">Submit manuscript</button></div>
        </section>
        <Link href="/author" class="text-sm font-semibold text-muted">Cancel</Link>
    </form>
</template>
