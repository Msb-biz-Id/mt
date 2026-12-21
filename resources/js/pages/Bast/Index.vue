<script setup lang="ts">
import { Badge, Card, PageHeader, Pagination } from '@/components/ui';import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';import { Head, Link } from '@inertiajs/vue3';
defineProps<{ basts: { data: any[]; links: any[] }; canIssue: boolean }>();
</script>

<template>
    <Head title="BAST" />
    <AppLayout>
        <PageHeader title="BAST" subtitle="Berita Acara Serah Terima Pekerjaan — proyek Baru" />
        <div class="space-y-3">
            <Card v-for="b in basts.data" :key="b.id">
                <div class="flex items-center justify-between">
                    <div><Link :href="`/basts/${b.id}`" class="font-semibold hover:underline">{{ b.number }} — {{ b.title }}</Link><p class="text-xs text-slate-500">{{ b.project?.title }} · {{ b.vendor?.name }} · {{ formatDate(b.handover_date) }}</p></div>
                    <Badge :tone="b.status === 'selesai' ? 'green' : 'blue'">{{ b.status }}</Badge>
                </div>
            </Card>
            <p v-if="basts.data.length === 0" class="rounded-xl border border-dashed border-slate-300 p-10 text-center text-sm text-slate-400">Belum ada BAST.</p>
        </div>
        <Pagination :links="basts.links" />
    </AppLayout>
</template>
