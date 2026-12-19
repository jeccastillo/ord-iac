<script setup>
import { Head } from '@inertiajs/vue3';
import PublicLayout from '../../Layouts/PublicLayout.vue';

defineOptions({ layout: PublicLayout });
// body is CMS HTML authored by ORD staff; backend must sanitize before storing/returning.
defineProps({ page: { type: Object, required: true } });
</script>

<template>
    <Head :title="page.title" />
    <div class="mx-auto max-w-3xl px-4 py-12 sm:px-6">
        <h1 class="text-4xl font-extrabold">{{ page.title }}</h1>
        <p v-if="!page.body?.trim()" class="mt-8 rounded-lg border border-slate-200 bg-slate-50 px-4 py-6 text-slate-600">
            This page has no content yet. Please check back soon.
        </p>
        <div v-else class="cms mt-8 space-y-4 text-lg leading-8 [&_a]:text-brand-600 [&_a]:underline [&_h2]:mt-8 [&_h2]:text-2xl [&_h2]:font-bold [&_li]:ml-5 [&_ul]:list-disc" v-html="page.body"></div>
    </div>
</template>
