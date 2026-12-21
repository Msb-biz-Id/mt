<script setup lang="ts">
import { cn } from '@/lib/utils';import { computed } from 'vue';
const props = withDefaults(defineProps<{
    variant?: 'default' | 'outline' | 'ghost' | 'destructive' | 'secondary';
    size?: 'sm' | 'md' | 'lg';
    type?: 'button' | 'submit';
    disabled?: boolean;
    class?: string;
}>(), { variant: 'default', size: 'md', type: 'button', disabled: false, class: '' });

const classes = computed(() => cn(
    'inline-flex items-center justify-center gap-2 rounded-lg font-medium transition disabled:cursor-not-allowed disabled:opacity-50 focus:outline-none focus:ring-2 focus:ring-slate-400',
    props.size === 'sm' && 'h-8 px-3 text-xs',
    props.size === 'md' && 'h-9 px-4 text-sm',
    props.size === 'lg' && 'h-11 px-5 text-base',
    props.variant === 'default' && 'bg-slate-900 text-white hover:bg-slate-700',
    props.variant === 'secondary' && 'bg-slate-100 text-slate-900 hover:bg-slate-200',
    props.variant === 'outline' && 'border border-slate-300 bg-white text-slate-900 hover:bg-slate-50',
    props.variant === 'ghost' && 'text-slate-700 hover:bg-slate-100',
    props.variant === 'destructive' && 'bg-red-600 text-white hover:bg-red-700',
    props.class,
));
</script>

<template>
    <button :type="type" :disabled="disabled" :class="classes">
        <slot />
    </button>
</template>
