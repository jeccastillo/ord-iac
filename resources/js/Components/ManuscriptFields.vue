<script setup>
import { computed, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
// Details fields shared by wizard steps 1 and 2. Mutates the Inertia form passed in (same pattern as the rest of the app).
const props = defineProps({ form: { type: Object, required: true }, subjectAreas: { type: Array, default: () => [] }, articleTypes: { type: Array, default: () => [] } });
const me = computed(() => usePage().props.auth?.user);
const kw = ref('');
const kwInput = ref(null);
const words = () => props.form.abstract.trim().split(/\s+/).filter(Boolean).length;
const addKw = () => { const v = kw.value.replace(/,/g, '').trim(); if (v && !props.form.keywords.includes(v)) props.form.keywords.push(v); kw.value = ''; };
const addAuthor = () => props.form.coauthors.push({ name: '', affiliation: '', email: '' });
const err = (k) => props.form.errors[k];
// Called by the wizard before reportValidity so an empty keyword list blocks Continue.
defineExpose({ checkKeywords() { addKw(); kwInput.value?.setCustomValidity(props.form.keywords.length ? '' : 'Add at least one keyword.'); } });
</script>

<template>
    <div class="card space-y-5">
        <h2 class="text-lg font-bold">Manuscript details</h2>
        <div><label for="title" class="label">Title</label><input id="title" v-model="form.title" class="field" required /><p v-if="err('title')" class="err" role="alert">{{ err('title') }}</p></div>
        <div><label for="abstract" class="label">Abstract <span class="font-normal text-muted">· {{ words() }} of 250 words</span></label><textarea id="abstract" v-model="form.abstract" rows="6" class="field" required></textarea><p v-if="err('abstract')" class="err" role="alert">{{ err('abstract') }}</p></div>
        <div>
            <label for="kw" class="label">Keywords</label>
            <div class="flex flex-wrap items-center gap-2 rounded-lg border border-slate-300 p-2">
                <span v-for="k in form.keywords" :key="k" class="inline-flex items-center gap-1 rounded-full bg-brand-50 px-2.5 py-0.5 text-xs font-semibold text-brand-700">{{ k }}<button type="button" class="px-0.5" :aria-label="`Remove ${k}`" @click="form.keywords = form.keywords.filter((x) => x !== k)">×</button></span>
                <input id="kw" ref="kwInput" v-model="kw" class="min-w-32 flex-1 rounded px-1 py-1 text-sm" placeholder="Add keyword, press Enter" @keydown.enter.prevent="addKw" @input="kwInput.setCustomValidity('')" @blur="addKw" />
            </div>
            <p v-if="err('keywords')" class="err" role="alert">{{ err('keywords') }}</p>
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="area" class="label">Subject area</label>
                <select id="area" v-model="form.subject_area" class="field" required><option value="" disabled>Select…</option><option v-for="s in subjectAreas" :key="s" :value="s">{{ s }}</option></select>
                <p v-if="err('subject_area')" class="err" role="alert">{{ err('subject_area') }}</p>
            </div>
            <div>
                <label for="atype" class="label">Article type</label>
                <select id="atype" v-model="form.article_type" class="field" required><option value="" disabled>Select…</option><option v-for="t in articleTypes" :key="t.value" :value="t.value">{{ t.label }}</option></select>
                <p v-if="err('article_type')" class="err" role="alert">{{ err('article_type') }}</p>
            </div>
        </div>
        <fieldset>
            <legend class="label">Authors</legend>
            <div v-if="me" class="mb-3 flex items-center gap-3 rounded-lg border border-line p-3"><span class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-50 text-xs font-bold text-brand-700" aria-hidden="true">{{ me.name.split(' ').map((w) => w[0]).slice(0, 2).join('') }}</span><span class="font-semibold">{{ me.name }}</span><span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">Corresponding</span></div>
            <div v-for="(a, i) in form.coauthors" :key="i" class="mb-3 grid gap-2 rounded-lg border border-line p-3 sm:grid-cols-[1fr_1fr_1fr_auto]">
                <div><label :for="`ca-n-${i}`" class="sr-only">Co-author {{ i + 1 }} name</label><input :id="`ca-n-${i}`" v-model="a.name" class="field" placeholder="Name" required /></div>
                <div><label :for="`ca-a-${i}`" class="sr-only">Co-author {{ i + 1 }} affiliation</label><input :id="`ca-a-${i}`" v-model="a.affiliation" class="field" placeholder="Affiliation" /></div>
                <div><label :for="`ca-e-${i}`" class="sr-only">Co-author {{ i + 1 }} email</label><input :id="`ca-e-${i}`" v-model="a.email" type="email" class="field" placeholder="Email" /></div>
                <button type="button" class="btn" @click="form.coauthors.splice(i, 1)">Remove</button>
            </div>
            <button type="button" class="btn" @click="addAuthor">+ Add co-author</button>
        </fieldset>
    </div>
</template>
