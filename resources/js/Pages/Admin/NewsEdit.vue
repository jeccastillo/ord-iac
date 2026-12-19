<script setup>
import PortalLayout from '../../Layouts/PortalLayout.vue';
import ContentForm from '../../Components/ContentForm.vue';

defineOptions({ layout: PortalLayout });
// Props per docs/ARCHITECTURE.md: news{id,title,excerpt,body,published_at}|null
defineProps({ news: { type: Object, default: null } });
const fields = [
    { key: 'title', label: 'Title' },
    { key: 'excerpt', label: 'Excerpt', hint: 'Plain text, up to 500 characters.' },
    { key: 'body', label: 'Body (HTML)', type: 'textarea', hint: 'Allowed tags: p, br, h2, h3, ul, ol, li, strong, em, a, blockquote. Anything else is removed on save.' },
    { key: 'published_at', label: 'Publish date', type: 'date', hint: 'Leave empty to keep it as a draft.' },
];
</script>

<template><ContentForm :key="news?.id ?? 'new'" :title="news ? 'Edit news item' : 'New news item'" url="/admin/news" :record="news" :fields="fields" /></template>
