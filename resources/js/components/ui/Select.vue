<script setup lang="ts">
import { cn } from '@/lib/utils';
defineProps<{ modelValue?: string | number | null; options?: { value: string | number; label: string }[]; placeholder?: string; class?: string }>();
defineEmits<{ (e: 'update:modelValue', value: string): void }>();
</script>

<template>
    <select
        :value="modelValue ?? ''"
        :class="cn('h-9 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-slate-500 focus:outline-none focus:ring-1 focus:ring-slate-500', $props.class)"
        @change="$emit('update:modelValue', ($event.target as HTMLSelectElement).value)"
    >
        <option v-if="placeholder !== undefined" value="">{{ placeholder }}</option>
        <option v-for="o in options ?? []" :key="o.value" :value="o.value">{{ o.label }}</option>
        <slot />
    </select>
</template>
