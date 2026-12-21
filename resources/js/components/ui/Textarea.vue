<script setup lang="ts">
import { cn } from '@/lib/utils';
withDefaults(defineProps<{ modelValue?: string | null; rows?: number; placeholder?: string; class?: string }>(), { modelValue: '', rows: 3, placeholder: '', class: '' });
defineEmits<{ (e: 'update:modelValue', value: string): void }>();
</script>

<template>
    <textarea
        :rows="rows"
        :value="modelValue ?? ''"
        :placeholder="placeholder"
        :class="cn('w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-slate-500 focus:outline-none focus:ring-1 focus:ring-slate-500', $props.class)"
        @input="$emit('update:modelValue', ($event.target as HTMLTextAreaElement).value)"
    />
</template>
