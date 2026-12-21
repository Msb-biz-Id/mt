<script setup lang="ts">
defineProps<{ open: boolean; title: string }>();
defineEmits<{ (e: 'close'): void }>();
</script>

<template>
    <div v-if="open" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" @click.self="$emit('close')">
        <div class="max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-xl bg-white shadow-xl">
            <header class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                <h3 class="text-sm font-semibold text-slate-900">{{ title }}</h3>
                <button class="text-slate-400 hover:text-slate-700" @click="$emit('close')">&times;</button>
            </header>
            <div class="p-4"><slot /></div>
        </div>
    </div>
</template>
