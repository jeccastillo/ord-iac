<script setup>
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { fmtDateTime } from '../utils/format';
// comments: [{id,body,author_name?,created_at,visibility}]. Backend filters by visibility; label is display only.
const props = defineProps({
    comments: { type: Array, default: () => [] },
    postUrl: String,
    visibilities: { type: Array, default: () => ['everyone', 'reviewers', 'confidential', 'staff'] },
});
const labels = { everyone: 'Everyone on this item', reviewers: 'Reviewers only', confidential: 'Confidential to decision-maker', staff: 'Internal staff' };
const tones = { everyone: 'bg-ok-100 text-ok-700', reviewers: 'bg-brand-50 text-brand-700', confidential: 'bg-bad-100 text-bad-700', staff: 'bg-warn-100 text-warn-700' };
const form = useForm({ body: '', visibility: props.visibilities[0] });
const submit = () => form.post(props.postUrl, { preserveScroll: true, onSuccess: () => form.reset('body') });
const short = { everyone: 'Everyone', reviewers: 'Reviewers', confidential: 'Confidential', staff: 'Staff' };
const opts = computed(() => props.visibilities);
</script>

<template>
    <section aria-label="Comments">
        <ul class="space-y-3">
            <li v-for="c in comments" :key="c.id" class="rounded-lg border border-line p-4">
                <div class="mb-1 flex flex-wrap items-center gap-2 text-sm">
                    <strong>{{ c.author_name ?? c.user?.name ?? "Staff" }}</strong>
                    <span class="text-muted">{{ fmtDateTime(c.created_at) }}</span>
                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold" :class="tones[c.visibility]">Visible to: {{ labels[c.visibility] ?? c.visibility }}</span>
                </div>
                <p class="whitespace-pre-line text-sm">{{ c.body }}</p>
            </li>
            <li v-if="!comments.length" class="text-sm text-muted">No comments yet.</li>
        </ul>
        <form v-if="postUrl" class="mt-4 space-y-3" @submit.prevent="submit">
            <div>
                <label for="comment-body" class="label">Add a comment</label>
                <textarea id="comment-body" v-model="form.body" rows="3" class="field" required></textarea>
                <p v-if="form.errors.body" class="err" role="alert">{{ form.errors.body }}</p>
            </div>
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p id="comment-vis-label" class="label">Visible to</p>
                    <div id="comment-vis" role="radiogroup" aria-labelledby="comment-vis-label" class="inline-flex flex-wrap overflow-hidden rounded-lg border border-line">
                        <label v-for="v in opts" :key="v" class="flex cursor-pointer items-center gap-2 border-r border-line px-3 py-2 text-sm font-semibold last:border-r-0" :class="form.visibility === v ? 'bg-brand-50 text-brand-700' : 'bg-white'">
                            <input v-model="form.visibility" type="radio" name="visibility" :value="v" :aria-label="v" class="h-4 w-4" />
                            <span aria-hidden="true">{{ short[v] }}</span>
                        </label>
                    </div>
                </div>
                <button class="btn" :disabled="form.processing">Post comment</button>
            </div>
        </form>
    </section>
</template>
