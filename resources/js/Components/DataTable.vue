<script setup>
// columns: [{key,label}]; rows: array. Cells via slot `cell-<key>` ({row}); default prints row[key].
defineProps({ columns: { type: Array, required: true }, rows: { type: Array, default: () => [] }, caption: String, empty: { type: String, default: 'Nothing to show yet.' } });
</script>

<template>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <caption v-if="caption" class="sr-only">{{ caption }}</caption>
            <thead>
                <tr class="border-b border-line">
                    <th v-for="c in columns" :key="c.key" scope="col" class="px-4 py-3 text-xs font-bold uppercase tracking-wider text-slate-600">{{ c.label }}</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(row, i) in rows" :key="row.id ?? i" class="border-b border-line last:border-0">
                    <td v-for="c in columns" :key="c.key" class="px-4 py-3.5 align-middle">
                        <slot :name="'cell-' + c.key" :row="row">{{ row[c.key] ?? '—' }}</slot>
                    </td>
                </tr>
                <tr v-if="!rows.length"><td :colspan="columns.length" class="px-4 py-10 text-center text-muted">{{ empty }}</td></tr>
            </tbody>
        </table>
    </div>
</template>
