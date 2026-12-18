<script setup>
import { ref } from 'vue';
const props = defineProps({
    modelValue: { default: null }, label: { type: String, required: true }, hint: String, error: String, existingName: String,
    accept: { type: String, default: '.docx,.pdf' }, id: { type: String, required: true },
});
const emit = defineEmits(['update:modelValue']);
const over = ref(false);
const input = ref(null);
const pick = (f) => f && emit('update:modelValue', f);
const onDrop = (e) => { over.value = false; pick(e.dataTransfer.files[0]); };
const size = (f) => `${Math.max(1, Math.round(f.size / 1024))} KB`;
</script>

<template>
    <div>
        <label :for="id" class="label">{{ label }}</label>
        <p v-if="hint" :id="id + '-hint'" class="mb-2 text-sm text-muted">{{ hint }}</p>
        <div class="rounded-xl border-2 border-dashed p-5 text-center transition" :class="over ? 'border-brand-600 bg-brand-50' : 'border-slate-300'"
            @dragover.prevent="over = true" @dragleave="over = false" @drop.prevent="onDrop">
            <p v-if="modelValue" class="text-sm font-semibold break-all">{{ modelValue.name }} <span class="font-normal text-muted">· {{ size(modelValue) }}</span></p>
            <p v-else-if="existingName" class="text-sm font-semibold break-all">Already uploaded: {{ existingName }}</p>
            <p v-else class="text-sm font-semibold">Drop your file here <span class="font-normal text-muted">({{ accept }})</span></p>
            <button type="button" class="btn mt-3" @click="input.click()">{{ modelValue || existingName ? 'Replace file' : 'Browse files' }}</button>
            <input :id="id" ref="input" type="file" class="sr-only" tabindex="-1" :accept="accept" :aria-describedby="hint ? id + '-hint' : undefined" @change="pick($event.target.files[0])" />
        </div>
        <p v-if="error" class="err" role="alert">{{ error }}</p>
    </div>
</template>
