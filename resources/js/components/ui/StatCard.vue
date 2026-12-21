<script setup lang="ts">
defineProps<{ label: string; value: string; hint?: string; tone?: 'slate' | 'green' | 'amber' | 'red' }>();
</script>

<template>
    <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <p class="text-xs uppercase tracking-wide text-slate-500">{{ label }}</p>
        <p class="mt-1 text-xl font-bold" :class="{ 'text-slate-900': !tone || tone === 'slate', 'text-emerald-600': tone === 'green', 'text-amber-600': tone === 'amber', 'text-red-600': tone === 'red' }">{{ value }}</p>
        <p v-if="hint" class="mt-1 text-xs text-slate-500">{{ hint }}</p>
    </div>
</template>
