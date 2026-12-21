<script setup lang="ts">
import { cn } from '@/lib/utils';
withDefaults(defineProps<{
    type?: string;
    modelValue?: string | number | null;
    placeholder?: string;
    required?: boolean;
    disabled?: boolean;
    step?: string;
    class?: string;
}>(), { type: 'text', modelValue: '', placeholder: '', required: false, disabled: false, step: undefined, class: '' });

defineEmits<{ (e: 'update:modelValue', value: string | number): void }>();
</script>

<template>
    <input
        :type="type"
        :value="modelValue ?? ''"
        :placeholder="placeholder"
        :required="required"
        :disabled="disabled"
        :step="step"
        :class="cn('h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-slate-500 focus:outline-none focus:ring-1 focus:ring-slate-500', $props.class)"
        @input="$emit('update:modelValue', ($event.target as HTMLInputElement).value)"
    />
</template>
