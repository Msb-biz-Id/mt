<script setup lang="ts">
import { Link } from '@inertiajs/vue3';import { ArrowLeft } from 'lucide-vue-next';
defineProps<{ title: string; subtitle?: string; backHref?: string }>();
</script>

<template>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-start gap-3">
            <Link v-if="backHref" :href="backHref" class="mt-1 rounded-lg border border-slate-200 p-1.5 text-slate-500 hover:bg-slate-100" aria-label="Kembali">
                <ArrowLeft class="h-4 w-4" />
            </Link>
            <div>
                <h1 class="text-xl font-bold text-slate-900">{{ title }}</h1>
                <p v-if="subtitle" class="text-sm text-slate-500">{{ subtitle }}</p>
            </div>
        </div>
        <div class="flex items-center gap-2"><slot /></div>
    </div>
</template>
