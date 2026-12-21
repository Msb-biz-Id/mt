<script setup lang="ts">
import { Badge, Card, PageHeader, Pagination } from '@/components/ui';import AppLayout from '@/layouts/AppLayout.vue';
import { formatRupiah } from '@/lib/format';import { Head, Link } from '@inertiajs/vue3';
defineProps<{ spks: { data: any[]; links: any[] }; canIssue: boolean; canSign: boolean }>();
</script>

<template>
    <Head title="SPK" />
    <AppLayout>
        <PageHeader title="SPK" subtitle="Surat Perintah Kerja — proyek Baru" />
        <div class="space-y-3">
            <Card v-for="s in spks.data" :key="s.id">
                <div class="flex items-center justify-between">
                    <div>
                        <Link :href="`/spks/${s.id}`" class="font-semibold hover:underline">{{ s.number }} — {{ s.title }}</Link>
                        <p class="text-xs text-slate-500">{{ s.project?.title }} · {{ s.vendor?.name }} · {{ formatRupiah(s.total_value) }}</p>
                    </div>
                    <Badge :tone="s.status === 'ditandatangani' ? 'green' : 'blue'">{{ s.status }}</Badge>
                </div>
            </Card>
            <p v-if="spks.data.length === 0" class="rounded-xl border border-dashed border-slate-300 p-10 text-center text-sm text-slate-400">Belum ada SPK.</p>
        </div>
        <Pagination :links="spks.links" />
    </AppLayout>
</template>
