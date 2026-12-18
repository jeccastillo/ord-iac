<script setup>
import { computed } from 'vue';
const props = defineProps({ stage: { type: [Number, String], default: null }, status: { type: String, default: '' } });
const steps = ['Account', 'Submission', 'Desk review', 'Peer review', 'Decision', 'Final validation', 'Publication'];
const byStatus = [
    [/^(draft)$/, 2], [/^(submitted|under_desk_review|returned_for_formatting|desk_rejected)$/, 3],
    [/^(awaiting_reviewers|under_review)$/, 4], [/^(accepted|minor_revisions|major_revisions|rejected)$/, 5],
    [/^(revision_submitted|copyediting)$/, 6], [/^(ready_for_publication)$/, 7], [/^(published)$/, 8],
];
// Accepts a 1-7 number, a step name, or falls back to the status value.
const current = computed(() => {
    const s = props.stage;
    if (typeof s === 'number' || /^\d+$/.test(s ?? '')) return Number(s);
    const i = steps.findIndex((x) => x.toLowerCase() === String(s ?? '').toLowerCase());
    if (i >= 0) return i + 1;
    const key = (props.status || '').toLowerCase().replace(/[\s-]+/g, '_');
    return byStatus.find(([re]) => re.test(key))?.[1] ?? 1;
});
</script>

<template>
    <ol class="flex w-full" aria-label="Progress">
        <li v-for="(label, i) in steps" :key="label" class="flex-1 text-center" :aria-current="current === i + 1 ? 'step' : undefined">
            <div class="flex items-center">
                <span class="h-0.5 flex-1" :class="i === 0 ? 'bg-transparent' : current > i ? 'bg-brand-600' : 'bg-line'" aria-hidden="true"></span>
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border-2 text-xs font-bold"
                    :class="current > i + 1 ? 'border-brand-600 bg-brand-600 text-white' : current === i + 1 ? 'border-brand-600 bg-white text-brand-600 ring-4 ring-brand-100' : 'border-line bg-white text-slate-600'">
                    <template v-if="current > i + 1">✓</template><template v-else>{{ i + 1 }}</template>
                </span>
                <span class="h-0.5 flex-1" :class="i === steps.length - 1 ? 'bg-transparent' : current > i + 1 ? 'bg-brand-600' : 'bg-line'" aria-hidden="true"></span>
            </div>
            <span class="mt-1.5 block text-xs" :class="current === i + 1 ? 'font-bold text-ink' : 'text-slate-600'">{{ label }}<span class="sr-only">{{ current > i + 1 ? ' (done)' : current === i + 1 ? ' (current)' : '' }}</span></span>
        </li>
    </ol>
</template>
