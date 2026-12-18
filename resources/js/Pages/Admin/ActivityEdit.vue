<script setup>
import PortalLayout from '../../Layouts/PortalLayout.vue';
import ContentForm from '../../Components/ContentForm.vue';

defineOptions({ layout: PortalLayout });
// Props per docs/ARCHITECTURE.md: activity{id,title,body}|null
defineProps({ activity: { type: Object, default: null } });
const fields = [
    { key: 'title', label: 'Title' },
    { key: 'body', label: 'Body (HTML)', type: 'textarea', hint: 'Allowed tags: p, br, h2, h3, ul, ol, li, strong, em, a, blockquote. Anything else is removed on save.' },
];
</script>

<template><ContentForm :key="activity?.id ?? 'new'" :title="activity ? 'Edit activity' : 'New activity'" url="/admin/activities" :record="activity" :fields="fields" /></template>
