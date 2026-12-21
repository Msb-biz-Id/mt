<script setup lang="ts">
import { Badge, Card, StatCard } from '@/components/ui';import AppLayout from '@/layouts/AppLayout.vue';
import { formatRupiah } from '@/lib/format';import { Head, Link } from '@inertiajs/vue3';import { Bar } from 'vue-chartjs';import { Chart as ChartJS, BarElement, CategoryScale, Legend, LinearScale, Title, Tooltip } from 'chart.js';
ChartJS.register(CategoryScale, LinearScale, BarElement, Title, Tooltip, Legend);

defineProps<{
    stats: { outlets: number; projects: number; total_kas: number | null; invoices_overdue: number; bills_overdue: number | null; spk_pending: number };
    cost: { total_nilai_kontrak: number; total_kas_masuk: number; total_kas_keluar: number; total_proyeksi_laba: number; projects: { code: string; title: string; nilai_kontrak: number; biaya: number }[] } | null;
    accounts: { id: number; name: string; balance: number; bank?: string }[];
    projects: { id: number; code: string; title: string; procurement_type: string; outlet?: { name: string } }[];
}>();

const chartData = (cost: { projects: { code: string; nilai_kontrak: number; biaya: number }[] }) => ({
    labels: cost.projects.map((p) => p.code),
    datasets: [
        { label: 'Nilai Kontrak', data: cost.projects.map((p) => p.nilai_kontrak), backgroundColor: '#1e293b' },
        { label: 'Biaya', data: cost.projects.map((p) => p.biaya), backgroundColor: '#f59e0b' },
    ],
});
const chartOptions = { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' as const } } };
</script>

<template>
    <Head title="Dashboard" />
    <AppLayout>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard label="Outlet" :value="String(stats.outlets)" />
            <StatCard label="Proyek" :value="String(stats.projects)" />
            <StatCard v-if="stats.total_kas !== null" label="Total Kas & Bank" :value="formatRupiah(stats.total_kas)" tone="green" />
            <StatCard label="Invoice Jatuh Tempo" :value="String(stats.invoices_overdue)" :tone="stats.invoices_overdue ? 'red' : 'slate'" :hint="`${stats.bills_overdue ?? 0} hutang overdue · ${stats.spk_pending} SPK menunggu TTD`" />
        </div>

        <div v-if="cost" class="mt-6 grid gap-4 lg:grid-cols-3">
            <StatCard label="Nilai Kontrak" :value="formatRupiah(cost.total_nilai_kontrak)" />
            <StatCard label="Kas Masuk / Keluar" :value="`${formatRupiah(cost.total_kas_masuk)} / ${formatRupiah(cost.total_kas_keluar)}`" />
            <StatCard label="Proyeksi Laba" :value="formatRupiah(cost.total_proyeksi_laba)" tone="green" />
        </div>

        <div class="mt-6 grid gap-4 lg:grid-cols-3">
            <Card title="Anggaran vs Biaya per Proyek" class="lg:col-span-2">
                <div v-if="cost" class="h-72"><Bar :data="chartData(cost)" :options="chartOptions" /></div>
                <p v-else class="py-10 text-center text-sm text-slate-400">Grafik hanya untuk Direktur/Manajer/Akuntan.</p>
            </Card>
            <Card title="Saldo Akun Kas/Bank">
                <ul class="space-y-2">
                    <li v-for="a in accounts" :key="a.id" class="flex items-center justify-between text-sm">
                        <span>{{ a.name }} <span v-if="a.bank" class="text-xs text-slate-400">({{ a.bank }})</span></span>
                        <span class="font-medium">{{ formatRupiah(a.balance) }}</span>
                    </li>
                </ul>
            </Card>
        </div>

        <Card class="mt-6" title="Proyek Terbaru">
            <ul class="divide-y divide-slate-100">
                <li v-for="p in projects" :key="p.id" class="flex items-center justify-between py-2 text-sm">
                    <div>
                        <Link :href="`/projects/${p.id}`" class="font-medium text-slate-900 hover:underline">{{ p.title }}</Link>
                        <p class="text-xs text-slate-500">{{ p.code }} · {{ p.outlet?.name }}</p>
                    </div>
                    <Badge :tone="p.procurement_type === 'baru' ? 'blue' : p.procurement_type === 'renovasi' ? 'amber' : 'slate'">{{ p.procurement_type }}</Badge>
                </li>
            </ul>
        </Card>
    </AppLayout>
</template>
