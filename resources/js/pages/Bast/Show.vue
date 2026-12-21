<script setup lang="ts">
import { Badge, Button, PageHeader } from '@/components/ui';import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
const props = defineProps<{ bast: any; html: string }>();
const sign = () => useForm({ party: props.bast.signed_vendor_at ? 'msc' : 'vendor' }).post(`/basts/${props.bast.id}/sign`, { preserveScroll: true });
const complete = () => useForm({}).post(`/basts/${props.bast.id}/complete`, { preserveScroll: true });
</script>

<template>
    <Head :title="`BAST ${bast.number}`" />
    <AppLayout>
        <PageHeader :title="`BAST ${bast.number}`" :subtitle="`${bast.project?.title} · ${bast.vendor?.name}`" back-href="/basts">
            <Badge :tone="bast.status === 'selesai' ? 'green' : 'blue'">{{ bast.status }}</Badge>
        </PageHeader>
        <div class="mb-4 flex gap-2"><Button size="sm" @click="sign">Tanda Tangan {{ bast.signed_vendor_at ? 'MSC' : 'Vendor' }}</Button><Button size="sm" variant="outline" @click="complete">Tandai Selesai</Button></div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <div class="prose prose-sm max-w-none overflow-x-auto rounded-lg border border-slate-200 bg-white p-6" v-html="html" />
        </div>
    </AppLayout>
</template>
