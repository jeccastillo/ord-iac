<script setup>
defineProps({ title: { type: String, required: true }, crumb: String });
</script>

<template>
    <header class="flex flex-wrap items-center justify-between gap-4 border-b border-line bg-white px-8 py-5 pr-24">
        <div><p v-if="crumb" class="text-sm text-muted">{{ crumb }}</p><h1 class="text-2xl font-extrabold">{{ title }}</h1></div>
        <div class="flex items-center gap-3"><slot /></div>
    </header>
</template>
