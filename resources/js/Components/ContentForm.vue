<script setup>
import { Link, useForm, router } from '@inertiajs/vue3';
import PageHeader from './PageHeader.vue';
// Shared create/edit form for staff content. fields: [{key,label,type:'text'|'textarea'|'date',hint,disabled}]. record null means create.
const props = defineProps({ title: { type: String, required: true }, url: { type: String, required: true }, record: { type: Object, default: null }, fields: { type: Array, required: true } });
const toDate = (v) => (v ? String(v).slice(0, 10) : '');
const form = useForm(Object.fromEntries(props.fields.map((f) => [f.key, f.type === 'date' ? toDate(props.record?.[f.key]) : props.record?.[f.key] ?? ''])));
const submit = () => (props.record ? form.put(`${props.url}/${props.record.id}`) : form.post(props.url));
const remove = () => window.confirm('Delete this item? This cannot be undone.') && router.delete(`${props.url}/${props.record.id}`);
</script>

<template>
    <PageHeader :title="title" crumb="Content" />
    <div class="p-8">
        <form class="card max-w-3xl space-y-5" :aria-label="title" data-testid="content-form" @submit.prevent="submit">
            <div v-for="f in fields" :key="f.key">
                <label :for="`cf-${f.key}`" class="label">{{ f.label }}</label>
                <p v-if="f.hint" :id="`cf-${f.key}-hint`" class="mb-1.5 text-sm text-muted">{{ f.hint }}</p>
                <textarea v-if="f.type === 'textarea'" :id="`cf-${f.key}`" v-model="form[f.key]" rows="12" class="field font-mono" :aria-describedby="f.hint ? `cf-${f.key}-hint` : undefined"></textarea>
                <input v-else :id="`cf-${f.key}`" v-model="form[f.key]" :type="f.type ?? 'text'" class="field" :disabled="f.disabled" :aria-describedby="f.hint ? `cf-${f.key}-hint` : undefined" />
                <p v-if="form.errors[f.key]" class="err" role="alert">{{ form.errors[f.key] }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <button class="btn btn-primary" :disabled="form.processing" data-testid="content-save">Save</button>
                <Link href="/admin/content" class="btn">Cancel</Link>
                <button v-if="record" type="button" class="btn btn-danger ml-auto" data-testid="content-delete" @click="remove">Delete</button>
            </div>
        </form>
    </div>
</template>
