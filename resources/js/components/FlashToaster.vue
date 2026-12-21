<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';import { watch } from 'vue';import { toast, Toaster } from 'vue-sonner';import 'vue-sonner/style.css';

const page = usePage();
watch(() => (page.props as any).flash, (flash: any) => {
    if (flash?.success) toast.success(flash.success);
    if (flash?.error) toast.error(flash.error);
}, { immediate: true, deep: true });
</script>

<template>
    <Toaster position="top-right" rich-colors />
</template>
