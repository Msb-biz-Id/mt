<script setup lang="ts">
import { cn } from '@/lib/utils';import { computed } from 'vue';
const props = withDefaults(defineProps<{ tone?: 'slate' | 'green' | 'amber' | 'red' | 'blue' }>(), { tone: 'slate' });
const cls = computed(() => cn(
    'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium',
    props.tone === 'slate' && 'bg-slate-100 text-slate-700',
    props.tone === 'green' && 'bg-emerald-100 text-emerald-700',
    props.tone === 'amber' && 'bg-amber-100 text-amber-700',
    props.tone === 'red' && 'bg-red-100 text-red-700',
    props.tone === 'blue' && 'bg-blue-100 text-blue-700',
));
</script>

<template>
    <span :class="cls"><slot /></span>
</template>
