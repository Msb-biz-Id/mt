<script setup lang="ts">
import { Badge, Button, PageHeader } from '@/components/ui';import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
const props = defineProps<{ spk: any; html: string; canSign: boolean }>();
const sign = () => useForm({ party: props.spk.signed_vendor_at ? 'msc' : 'vendor' }).post(`/spks/${props.spk.id}/sign`, { preserveScroll: true });
const complete = () => useForm({}).post(`/spks/${props.spk.id}/complete`, { preserveScroll: true });
</script>

<template>
    <Head :title="`SPK ${spk.number}`" />
    <AppLayout>
        <PageHeader :title="`SPK ${spk.number}`" :subtitle="`${spk.project?.title} · ${spk.vendor?.name}`" back-href="/spks">
            <Badge :tone="spk.status === 'ditandatangani' ? 'green' : 'blue'">{{ spk.status }}</Badge>
            <button type="button" onclick="window.print()" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium hover:bg-slate-50">Cetak</button>
            <a :href="`/spks/${spk.id}/pdf?download=1`" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium hover:bg-slate-50">Unduh PDF</a>
        </PageHeader>
        <div v-if="canSign" class="mb-4 flex gap-2"><Button size="sm" @click="sign">Tanda Tangan {{ spk.signed_vendor_at ? 'MSC' : 'Vendor' }}</Button><Button size="sm" variant="outline" @click="complete">Tandai Selesai</Button></div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <div class="prose prose-sm max-w-none overflow-x-auto rounded-lg border border-slate-200 bg-white p-6" v-html="html" />
        </div>
        <div class="mt-3"><Link :href="`/projects/${spk.project?.id}`" class="text-sm text-slate-500 hover:underline">← Kembali ke proyek</Link></div>
    </AppLayout>
</template>
