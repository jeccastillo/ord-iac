<script setup>
import { computed } from 'vue';
const props = defineProps({ status: { type: String, default: '' } });
const label = computed(() => {
    const s = (props.status || '').replace(/[_-]+/g, ' ').trim();
    return s.charAt(0).toUpperCase() + s.slice(1);
});
const tone = computed(() => {
    const s = (props.status || '').toLowerCase().replace(/[\s-]+/g, '_');
    if (/(published|accepted|approved|completed|active|ongoing|completed|on_time)/.test(s)) return 'bg-ok-100 text-ok-700';
    if (/(reject|disapprov|ineligible|withdrawn|overdue|inactive_x)/.test(s)) return 'bg-bad-100 text-bad-700';
    if (/(revision|returned|invited|awaiting|pending)/.test(s)) return 'bg-warn-100 text-warn-700';
    if (/(draft|inactive)/.test(s)) return 'bg-slate-100 text-slate-700';
    return 'bg-brand-50 text-brand-700';
});
</script>

<template>
    <span class="inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold" :class="tone">{{ label }}</span>
</template>
