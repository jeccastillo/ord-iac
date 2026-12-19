<script setup>
import { computed } from 'vue';
import PortalLayout from '../../Layouts/PortalLayout.vue';
import ContentForm from '../../Components/ContentForm.vue';

defineOptions({ layout: PortalLayout });
// Props per docs/ARCHITECTURE.md: page{id,title,slug,body,slug_locked}|null
const props = defineProps({ page: { type: Object, default: null } });
const hint = 'Allowed tags: p, br, h2, h3, ul, ol, li, strong, em, a, blockquote. Anything else is removed on save.';
const fields = computed(() => [
    { key: 'title', label: 'Title' },
    { key: 'slug', label: 'Slug', hint: props.page?.slug_locked ? 'This page is in the main navigation, so its slug is locked.' : 'Lowercase letters, numbers and hyphens.', disabled: !!props.page?.slug_locked },
    { key: 'body', label: 'Body (HTML)', type: 'textarea', hint },
]);
</script>

<template><ContentForm :key="page?.id ?? 'new'" :title="page ? 'Edit page' : 'New page'" url="/admin/pages" :record="page" :fields="fields" /></template>
