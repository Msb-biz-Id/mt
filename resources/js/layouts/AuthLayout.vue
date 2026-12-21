<script setup lang="ts">
import FlashToaster from '@/components/FlashToaster.vue';
</script>

<template>
    <div class="flex min-h-screen items-center justify-center bg-slate-100 p-4">
        <div class="w-full max-w-md">
            <div class="mb-6 text-center">
                <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-slate-900 text-sm font-bold text-white">MS</div>
                <h1 class="text-xl font-bold text-slate-900">Multiverse Project</h1>
                <p class="text-sm text-slate-500">Manajemen Proyek, Monitoring & Keuangan</p>
            </div>
            <slot />
        </div>
        <FlashToaster />
    </div>
</template>
