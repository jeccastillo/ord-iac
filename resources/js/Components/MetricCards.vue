<script setup>
// Renders a {key: value} object (or [{label,value}]) as stat cards. Keys are humanised.
const props = defineProps({ items: { type: [Object, Array], default: () => ({}) } });
const list = () => (Array.isArray(props.items) ? props.items : Object.entries(props.items ?? {}).map(([k, v]) => ({ label: k.replace(/_/g, ' ').replace(/^./, (c) => c.toUpperCase()), value: v })));
</script>

<template>
    <dl class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div v-for="m in list()" :key="m.label" class="card"><dt class="text-sm text-muted">{{ m.label }}</dt><dd class="mt-2 text-3xl font-extrabold">{{ m.value ?? '—' }}</dd></div>
    </dl>
</template>
