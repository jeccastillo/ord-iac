<script setup>
import { computed, nextTick, ref } from 'vue';
// WAI-ARIA tabs: tablist/tab/tabpanel, roving tabindex, Left/Right/Home/End. One slot per tab id (#<id>).
const props = defineProps({ tabs: { type: Array, required: true }, label: { type: String, required: true }, id: { type: String, required: true } });
const active = ref(props.tabs[0]?.id);
const current = computed(() => (props.tabs.some((t) => t.id === active.value) ? active.value : props.tabs[0]?.id));
const btns = ref([]);
const go = async (i) => { const n = props.tabs.length; const t = props.tabs[(i + n) % n]; active.value = t.id; await nextTick(); btns.value[(i + n) % n]?.focus(); };
const key = (e, i) => { const k = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: props.tabs.length - 1 }[e.key]; if (k !== undefined) { e.preventDefault(); go(k); } };
</script>

<template>
    <div>
        <div role="tablist" :aria-label="label" class="flex flex-wrap gap-1 border-b border-line">
            <button v-for="(t, i) in tabs" :id="`${id}-tab-${t.id}`" :key="t.id" :ref="(el) => (btns[i] = el)" type="button" role="tab" :aria-selected="current === t.id" :aria-controls="`${id}-panel-${t.id}`" :tabindex="current === t.id ? 0 : -1"
                class="-mb-px border-b-2 px-4 py-2.5 text-sm font-semibold" :class="current === t.id ? 'border-brand-600 text-brand-700' : 'border-transparent text-slate-600 hover:text-ink'" @click="active = t.id" @keydown="key($event, i)">{{ t.label }}</button>
        </div>
        <div v-for="t in tabs" v-show="current === t.id" :id="`${id}-panel-${t.id}`" :key="t.id" role="tabpanel" :aria-labelledby="`${id}-tab-${t.id}`" tabindex="0" class="pt-4"><slot :name="t.id" /></div>
    </div>
</template>
