<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import PortalLayout from '../../Layouts/PortalLayout.vue';
import PageHeader from '../../Components/PageHeader.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import CommentThread from '../../Components/CommentThread.vue';
import { fmtDate } from '../../utils/format';

defineOptions({ layout: PortalLayout });
// Assumed: assignment{id,due_at,status,review?{scores,comments_to_authors,comments_confidential,recommendation}}; manuscript has NO author data.
const props = defineProps({ assignment: { type: Object, required: true }, manuscript: { type: Object, required: true }, comments: { type: Array, default: () => [] } });
const rubric = [
    ['originality', 'Originality & significance', 'Is the question new and does it matter?'],
    ['methodology', 'Methodology & rigor', 'Are the design and analysis sound?'],
    ['clarity', 'Clarity & organization', 'Is it easy to follow?'],
    ['literature', 'Literature review & references', 'Is prior work covered fairly?'],
];
const prev = props.assignment.review ?? {};
const form = useForm({
    scores: Object.fromEntries(rubric.map(([k]) => [k, prev.scores?.[k] ?? null])),
    comments_to_authors: prev.comments_to_authors ?? '', comments_confidential: prev.comments_confidential ?? '', recommendation: prev.recommendation ?? '',
});
const locked = computed(() => /completed|submitted/.test(props.assignment.status));
const avg = computed(() => { const v = Object.values(form.scores).filter(Boolean); return v.length ? (v.reduce((a, b) => a + b, 0) / v.length).toFixed(1) : '—'; });
const recs = [['accept', 'Accept as is'], ['minor_revisions', 'Minor revisions'], ['major_revisions', 'Major revisions'], ['reject', 'Reject']];
const submit = () => confirm('Submit review? You can\'t edit it after submitting.') && form.post(`/reviewer/assignments/${props.assignment.id}`);
</script>

<template>
    <Head title="Review manuscript" />
    <PageHeader title="Review manuscript" :crumb="`My reviews / ${assignment.id}`"><StatusBadge :status="assignment.status" /><span v-if="assignment.due_at" class="text-sm font-semibold text-muted">Due {{ fmtDate(assignment.due_at) }}</span></PageHeader>
    <form class="space-y-6 p-8" @submit.prevent="submit">
        <section class="card flex flex-wrap items-center justify-between gap-4">
            <div><h2 class="font-serif text-xl font-bold">{{ manuscript.title }}</h2><p class="mt-1 text-sm text-muted">Authors hidden</p></div>
            <a v-if="manuscript.anonymized_file_url" :href="manuscript.anonymized_file_url" class="btn">↓ Download manuscript</a>
        </section>
        <section v-if="manuscript.abstract" class="card"><h2 class="text-lg font-bold">Abstract</h2><p class="mt-3 font-serif leading-7">{{ manuscript.abstract }}</p></section>
        <section v-if="comments.length" class="card" aria-labelledby="ec"><h2 id="ec" class="mb-4 text-lg font-bold">Editor comments</h2><CommentThread :comments="comments" /></section>
        <div class="grid gap-6 xl:grid-cols-[1fr_340px]">
            <div class="space-y-6">
                <section class="card"><div class="flex justify-between"><h2 class="text-lg font-bold">Evaluation rubric</h2><span class="text-sm text-muted">1 = poor · 5 = excellent</span></div>
                    <fieldset v-for="[k, t, d] in rubric" :key="k" class="flex flex-wrap items-center justify-between gap-3 border-b border-line py-4 last:border-0" :disabled="locked">
                        <legend class="sr-only">{{ t }}</legend>
                        <div><p class="font-bold" aria-hidden="true">{{ t }}</p><p class="text-sm text-muted">{{ d }}</p></div>
                        <div class="flex gap-2">
                            <label v-for="n in 5" :key="n" class="relative"><input v-model="form.scores[k]" type="radio" :name="k" :value="n" class="peer sr-only" required /><span class="flex h-9 w-9 cursor-pointer items-center justify-center rounded-lg border border-line text-sm font-semibold peer-checked:border-brand-600 peer-checked:bg-brand-600 peer-checked:text-white peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-brand-600">{{ n }}</span></label>
                        </div>
                    </fieldset>
                    <p v-if="form.errors.scores" class="err" role="alert">{{ form.errors.scores }}</p>
                </section>
                <section class="card space-y-5">
                    <div><label for="cta" class="label">Comments for the authors <span class="text-bad-700" aria-hidden="true">*</span></label><textarea id="cta" v-model="form.comments_to_authors" rows="5" class="field" required :disabled="locked"></textarea><p v-if="form.errors.comments_to_authors" class="err" role="alert">{{ form.errors.comments_to_authors }}</p></div>
                    <div><label for="ccf" class="label">Confidential comments for the Editor-in-Chief</label><textarea id="ccf" v-model="form.comments_confidential" rows="4" class="field" :disabled="locked"></textarea></div>
                </section>
            </div>
            <div class="space-y-6">
                <section class="card space-y-2" role="radiogroup" aria-labelledby="rec-h" :aria-disabled="locked"><h2 id="rec-h" class="mb-2 text-lg font-bold">Recommendation</h2>
                    <label v-for="[v, l] in recs" :key="v" class="flex items-center gap-3 rounded-lg border p-3 text-sm font-semibold" :class="form.recommendation === v ? 'border-brand-600 bg-brand-50' : 'border-line'"><input v-model="form.recommendation" type="radio" name="recommendation" :value="v" :disabled="locked" required /> {{ l }}</label>
                    <p v-if="form.errors.recommendation" class="err" role="alert">{{ form.errors.recommendation }}</p>
                </section>
                <section class="card"><p class="flex justify-between text-sm"><span class="text-muted">Rubric average</span><strong>{{ avg }} / 5</strong></p>
                    <button v-if="!locked" class="btn btn-primary mt-4 w-full py-3" :disabled="form.processing">Submit review</button>
                    <p class="mt-3 text-center text-xs text-muted">{{ locked ? 'This review has been submitted.' : 'You can\'t edit your review after submitting.' }}</p>
                </section>
            </div>
        </div>
    </form>
</template>
