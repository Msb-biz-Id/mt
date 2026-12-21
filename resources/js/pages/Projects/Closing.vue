<script setup lang="ts">
import { Badge, Button, Card, PageHeader, StatCard } from '@/components/ui';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatRupiah } from '@/lib/format';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps<{
    project: any;
    summary: { total_budget: number; total_biaya: number; proyeksi_laba: number; overbudget: number };
    bridge: { saldo_kas: number; piutang: number; hutang: number };
    checks: { ap_lunas: boolean; ar_lunas: boolean; tanpa_overbudget: boolean };
    closing: any;
    canClose: boolean;
    canApprove: boolean;
}>();
const close = () => useForm({ notes: '' }).post(`/projects/${props.project.id}/closing`, { preserveScroll: true });
const approve = (id: number) => useForm({}).post(`/project-closings/${id}/approve`, { preserveScroll: true });
</script>

<template>
    <Head :title="`Penutupan — ${project.title}`" />
    <AppLayout>
        <PageHeader :title="`Penutupan Proyek — ${project.title}`" :subtitle="`${project.code} · ${project.outlet?.name}`" :back-href="`/projects/${project.id}`">
            <Button v-if="canClose && !closing" size="sm" @click="close">Tutup Proyek</Button>
            <Button v-if="closing && canApprove && !closing.approved_by" size="sm" @click="approve(closing.id)">Approve Penutupan</Button>
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-3">
            <StatCard label="Proyeksi Laba Final" :value="formatRupiah(summary.proyeksi_laba)" :tone="summary.proyeksi_laba >= 0 ? 'green' : 'red'" />
            <StatCard label="Sisa Kas Proyek" :value="formatRupiah(bridge.saldo_kas)" />
            <StatCard label="Hutang / Piutang" :value="`${formatRupiah(bridge.hutang)} / ${formatRupiah(bridge.piutang)}`" />
        </div>

        <Card class="mt-6" title="Syarat Penutupan">
            <ul class="space-y-2 text-sm">
                <li class="flex justify-between border-t border-slate-100 pt-2"><span>Semua hutang vendor lunas</span><Badge :tone="checks.ap_lunas ? 'green' : 'red'">{{ checks.ap_lunas ? 'OK' : 'Belum' }}</Badge></li>
                <li class="flex justify-between border-t border-slate-100 pt-2"><span>Semua invoice klien lunas</span><Badge :tone="checks.ar_lunas ? 'green' : 'red'">{{ checks.ar_lunas ? 'OK' : 'Belum' }}</Badge></li>
                <li class="flex justify-between border-t border-slate-100 pt-2"><span>Tidak ada item overbudget</span><Badge :tone="checks.tanpa_overbudget ? 'green' : 'amber'">{{ checks.tanpa_overbudget ? 'OK' : summary.overbudget + ' item' }}</Badge></li>
            </ul>
        </Card>

        <Card v-if="closing" class="mt-4" title="Data Penutupan">
            <dl class="grid gap-2 text-sm sm:grid-cols-2">
                <dt>Laba/Rugi Final</dt><dd>{{ formatRupiah(closing.laba_rugi_final) }}</dd>
                <dt>Total AP</dt><dd>{{ formatRupiah(closing.total_ap) }}</dd>
                <dt>Total AR</dt><dd>{{ formatRupiah(closing.total_ar) }}</dd>
                <dt>Kas Final</dt><dd>{{ formatRupiah(closing.cash_final) }}</dd>
            </dl>
        </Card>
    </AppLayout>
</template>
