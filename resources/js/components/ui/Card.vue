<script setup lang="ts">
import { cn } from '@/lib/utils';
withDefaults(defineProps<{ class?: string; title?: string; subtitle?: string }>(), { class: '', title: '', subtitle: '' });
</script>

<template>
    <section :class="cn('rounded-xl border border-slate-200 bg-white shadow-sm', $props.class)">
        <header v-if="title || $slots.header" class="border-b border-slate-100 px-4 py-3">
            <slot name="header">
                <h3 class="text-sm font-semibold text-slate-900">{{ title }}</h3>
                <p v-if="subtitle" class="text-xs text-slate-500">{{ subtitle }}</p>
            </slot>
        </header>
        <div class="p-4">
            <slot />
        </div>
    </section>
</template>
