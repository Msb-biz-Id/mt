<script setup lang="ts">
import { Card, PageHeader, StatCard } from '@/components/ui';import AppLayout from '@/layouts/AppLayout.vue';
import { formatRupiah } from '@/lib/format';import { Head } from '@inertiajs/vue3';
defineProps<{ report: { aset: number; kewajiban: number; ekuitas: number; laba_berjalan: number; rows: any[] } }>();
</script>

<template>
    <Head title="Neraca" />
    <AppLayout>
        <PageHeader title="Neraca (Balance Sheet)" />
        <div class="grid gap-4 sm:grid-cols-3">
            <StatCard label="Aset" :value="formatRupiah(report.aset)" />
            <StatCard label="Kewajiban" :value="formatRupiah(report.kewajiban)" />
            <StatCard label="Ekuitas" :value="formatRupiah(report.ekuitas)" tone="green" />
        </div>
        <Card class="mt-4" title="Rincian Akun">
            <table class="w-full text-sm">
                <tbody><tr v-for="r in report.rows" :key="r.code" class="border-t border-slate-100"><td class="py-1.5">{{ r.code }} — {{ r.name }}</td><td class="py-1.5 text-right">{{ formatRupiah(r.balance) }}</td></tr></tbody>
            </table>
        </Card>
    </AppLayout>
</template>
