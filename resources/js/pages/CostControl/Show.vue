<script setup lang="ts">
import { Badge, Card, PageHeader, StatCard } from '@/components/ui';import AppLayout from '@/layouts/AppLayout.vue';
import { formatRupiah } from '@/lib/format';import { Head } from '@inertiajs/vue3';
defineProps<{
    project: { id: number; code: string; title: string; outlet?: { name: string } };
    summary: { rows: { id: number; code: string; name: string; sub_group: string; budget: number; actual: number; variance: number; percent: number; status: string }[]; total_budget: number; total_actual: number; total_komitmen: number; total_biaya: number; proyeksi_laba: number; nilai_kontrak: number; overbudget: number };
    direct: Record<string, number>;
    bridge: Record<string, number>;
    bills: { id: number; number: string; vendor?: { name: string }; amount: string; paid_amount: string; status: string }[];
}>();
</script>

<template>
    <Head :title="`Cost Control — ${project.title}`" />
    <AppLayout>
        <PageHeader :title="`Cost Control — ${project.title}`" :subtitle="`${project.code} · ${project.outlet?.name}`" :back-href="`/projects/${project.id}`" />

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard label="Nilai Kontrak" :value="formatRupiah(summary.nilai_kontrak)" />
            <StatCard label="Total Biaya (Aktual + Komitmen)" :value="formatRupiah(summary.total_biaya)" tone="amber" />
            <StatCard label="Proyeksi Laba" :value="formatRupiah(summary.proyeksi_laba)" :tone="summary.proyeksi_laba >= 0 ? 'green' : 'red'" />
            <StatCard label="Item Overbudget" :value="String(summary.overbudget)" :tone="summary.overbudget ? 'red' : 'green'" />
        </div>

        <div class="mt-6 grid gap-4 lg:grid-cols-2">
            <Card title="Biaya Langsung & Overhead">
                <dl class="grid grid-cols-2 gap-2 text-sm">
                    <dt>Bahan</dt><dd class="text-right">{{ formatRupiah(direct.bahan) }}</dd>
                    <dt>Upah</dt><dd class="text-right">{{ formatRupiah(direct.upah) }}</dd>
                    <dt>Alat</dt><dd class="text-right">{{ formatRupiah(direct.alat) }}</dd>
                    <dt>Subkon</dt><dd class="text-right">{{ formatRupiah(direct.subkon) }}</dd>
                    <dt class="font-semibold">Total Langsung</dt><dd class="text-right font-semibold">{{ formatRupiah(direct.total_langsung) }}</dd>
                    <dt>Overhead</dt><dd class="text-right">{{ formatRupiah(direct.overhead) }}</dd>
                    <dt class="font-semibold">Total</dt><dd class="text-right font-semibold">{{ formatRupiah(direct.total) }}</dd>
                </dl>
            </Card>
            <Card title="Kemanakah Uangnya?">
                <dl class="grid grid-cols-2 gap-2 text-sm">
                    <dt>Kas Masuk</dt><dd class="text-right">{{ formatRupiah(bridge.kas_masuk) }}</dd>
                    <dt>Kas Keluar</dt><dd class="text-right">{{ formatRupiah(bridge.kas_keluar) }}</dd>
                    <dt>Saldo Kas Proyek</dt><dd class="text-right">{{ formatRupiah(bridge.saldo_kas) }}</dd>
                    <dt>Piutang</dt><dd class="text-right">{{ formatRupiah(bridge.piutang) }}</dd>
                    <dt>Hutang</dt><dd class="text-right">{{ formatRupiah(bridge.hutang) }}</dd>
                    <dt class="font-semibold">Kas + Piutang − Hutang</dt><dd class="text-right font-semibold">{{ formatRupiah(bridge.selisih) }}</dd>
                </dl>
            </Card>
        </div>

        <Card class="mt-6" title="Anggaran vs Realisasi per Item">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-2 py-2 text-left">Kode</th><th class="px-2 py-2 text-left">Item</th><th class="px-2 py-2 text-left">Grup</th><th class="px-2 py-2 text-right">Anggaran</th><th class="px-2 py-2 text-right">Aktual</th><th class="px-2 py-2 text-right">Selisih</th><th class="px-2 py-2 text-center">%</th><th class="px-2 py-2 text-center">Status</th></tr></thead>
                    <tbody>
                        <tr v-for="r in summary.rows" :key="r.id" class="border-t border-slate-100">
                            <td class="px-2 py-1.5">{{ r.code }}</td>
                            <td class="px-2 py-1.5">{{ r.name }}</td>
                            <td class="px-2 py-1.5">{{ r.sub_group }}</td>
                            <td class="px-2 py-1.5 text-right">{{ formatRupiah(r.budget) }}</td>
                            <td class="px-2 py-1.5 text-right">{{ formatRupiah(r.actual) }}</td>
                            <td class="px-2 py-1.5 text-right">{{ formatRupiah(r.variance) }}</td>
                            <td class="px-2 py-1.5 text-center">{{ r.percent }}%</td>
                            <td class="px-2 py-1.5 text-center"><Badge :tone="r.status === 'merah' ? 'red' : r.status === 'kuning' ? 'amber' : 'green'">{{ r.status }}</Badge></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Card>

        <Card class="mt-6" title="Tagihan Vendor (Hutang)">
            <ul class="space-y-2 text-sm">
                <li v-for="b in bills" :key="b.id" class="flex justify-between border-t border-slate-100 pt-2">
                    <span>{{ b.number }} — {{ b.vendor?.name }}</span>
                    <span>{{ formatRupiah(Number(b.amount) - Number(b.paid_amount)) }} sisa · {{ b.status }}</span>
                </li>
                <li v-if="bills.length === 0" class="text-slate-400">Belum ada tagihan vendor.</li>
            </ul>
        </Card>
    </AppLayout>
</template>
