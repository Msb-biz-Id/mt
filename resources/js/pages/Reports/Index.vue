<script setup lang="ts">
import { Button, Card, Input, PageHeader, StatCard } from '@/components/ui';import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatRupiah } from '@/lib/format';import { Head, Link, router } from '@inertiajs/vue3';import { ref } from 'vue';
const props = defineProps<{
    cost: { total_nilai_kontrak: number; total_proyeksi_laba: number; projects: any[] };
    income: { pendapatan: number; hpp: number; laba_kotor: number; beban: number; laba_bersih: number };
    arAging: { current: string; d30: string; d60: string };
    overdueBills: any[];
    filters: { start?: string; end?: string };
}>();
const start = ref(props.filters.start ?? '');
const end = ref(props.filters.end ?? '');
const apply = () => router.get('/reports', { start: start.value, end: end.value }, { preserveState: true });
</script>

<template>
    <Head title="Laporan" />
    <AppLayout>
        <PageHeader title="Laporan" subtitle="Laba/rugi, aging piutang & hutang, rekap proyek">
            <a href="/reports/projects.csv" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium hover:bg-slate-50">Export Proyek CSV</a>
            <a href="/reports/invoices.csv" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium hover:bg-slate-50">Export Invoice CSV</a>
        </PageHeader>
        <div class="mb-4 flex flex-wrap items-center gap-2"><Input v-model="start" type="date" class="w-40" /><Input v-model="end" type="date" class="w-40" /><Button size="sm" @click="apply">Terapkan</Button></div>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard label="Pendapatan" :value="formatRupiah(income.pendapatan)" />
            <StatCard label="Laba Kotor" :value="formatRupiah(income.laba_kotor)" />
            <StatCard label="Laba Bersih" :value="formatRupiah(income.laba_bersih)" :tone="income.laba_bersih >= 0 ? 'green' : 'red'" />
            <StatCard label="Proyeksi Laba Proyek" :value="formatRupiah(cost.total_proyeksi_laba)" tone="green" />
        </div>
        <div class="mt-6 grid gap-4 lg:grid-cols-2">
            <Card title="Aging Piutang Klien (AR)">
                <dl class="grid grid-cols-2 gap-2 text-sm"><dt>Belum jatuh tempo</dt><dd class="text-right">{{ formatRupiah(arAging?.current) }}</dd><dt>Overdue 1–30 hari</dt><dd class="text-right">{{ formatRupiah(arAging?.d30) }}</dd><dt>Overdue &gt; 30 hari</dt><dd class="text-right">{{ formatRupiah(arAging?.d60) }}</dd></dl>
            </Card>
            <Card title="Hutang Vendor Overdue">
                <ul class="space-y-1 text-sm">
                    <li v-for="b in overdueBills" :key="b.id" class="flex justify-between border-t border-slate-100 pt-1.5"><span>{{ b.vendor?.name }} · {{ b.number }}</span><span class="text-red-600">{{ formatRupiah(Number(b.amount) - Number(b.paid_amount)) }} · {{ formatDate(b.due_date) }}</span></li>
                    <li v-if="overdueBills.length === 0" class="text-slate-400">Tidak ada hutang overdue.</li>
                </ul>
            </Card>
        </div>
        <Card class="mt-6" title="Rekap Proyek">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-2 py-2 text-left">Proyek</th><th class="px-2 py-2 text-right">Nilai Kontrak</th><th class="px-2 py-2 text-right">Biaya</th><th class="px-2 py-2 text-right">Proyeksi Laba</th></tr></thead>
                <tbody><tr v-for="p in cost.projects" :key="p.id" class="border-t border-slate-100"><td class="px-2 py-1.5"><Link :href="`/projects/${p.id}`" class="hover:underline">{{ p.title }}</Link></td><td class="px-2 py-1.5 text-right">{{ formatRupiah(p.nilai_kontrak) }}</td><td class="px-2 py-1.5 text-right">{{ formatRupiah(p.biaya) }}</td><td class="px-2 py-1.5 text-right">{{ formatRupiah(p.proyeksi_laba) }}</td></tr></tbody>
            </table>
        </Card>
    </AppLayout>
</template>
