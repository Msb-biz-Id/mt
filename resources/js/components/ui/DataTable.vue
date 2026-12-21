<script setup lang="ts">
export interface Column {
    key: string;
    label: string;
    align?: 'left' | 'right' | 'center';
}

defineProps<{ columns: Column[]; rows: Record<string, unknown>[]; empty?: string }>();
</script>

<template>
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                    <th v-for="c in columns" :key="c.key" class="whitespace-nowrap px-3 py-2.5 font-medium" :class="`text-${c.align ?? 'left'}`">{{ c.label }}</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(row, ri) in rows" :key="ri" class="border-t border-slate-100 hover:bg-slate-50/60">
                    <td v-for="c in columns" :key="c.key" class="whitespace-nowrap px-3 py-2" :class="`text-${c.align ?? 'left'}`">
                        <slot :name="`cell-${c.key}`" :row="row">{{ row[c.key] ?? '-' }}</slot>
                    </td>
                </tr>
                <tr v-if="rows.length === 0">
                    <td :colspan="columns.length" class="px-3 py-10 text-center text-slate-400">{{ empty ?? 'Belum ada data.' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
