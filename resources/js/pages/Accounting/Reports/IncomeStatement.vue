<script setup lang="ts">
import { Card, PageHeader, StatCard } from '@/components/ui';import AppLayout from '@/layouts/AppLayout.vue';
import { formatRupiah } from '@/lib/format';import { Head } from '@inertiajs/vue3';
defineProps<{ report: { pendapatan: number; hpp: number; laba_kotor: number; beban: number; laba_operasi: number; laba_bersih: number; rows: any[] }; filters: any }>();
</script>

<template>
    <Head title="Laba Rugi" />
    <AppLayout>
        <PageHeader title="Laba Rugi (Income Statement)" />
        <div class="grid gap-4 sm:grid-cols-3">
            <StatCard label="Pendapatan" :value="formatRupiah(report.pendapatan)" />
            <StatCard label="HPP" :value="formatRupiah(report.hpp)" tone="amber" />
            <StatCard label="Laba Bersih" :value="formatRupiah(report.laba_bersih)" :tone="report.laba_bersih >= 0 ? 'green' : 'red'" />
        </div>
        <Card class="mt-4" title="Rincian">
            <table class="w-full text-sm">
                <tbody>
                    <tr class="border-t border-slate-100"><td class="py-1.5">Laba Kotor</td><td class="py-1.5 text-right font-medium">{{ formatRupiah(report.laba_kotor) }}</td></tr>
                    <tr class="border-t border-slate-100"><td class="py-1.5">Beban</td><td class="py-1.5 text-right">{{ formatRupiah(report.beban) }}</td></tr>
                    <tr class="border-t border-slate-100"><td class="py-1.5">Laba Operasi</td><td class="py-1.5 text-right font-medium">{{ formatRupiah(report.laba_operasi) }}</td></tr>
                    <tr v-for="r in report.rows" :key="r.code" class="border-t border-slate-100"><td class="py-1.5 text-slate-500">{{ r.code }} — {{ r.name }}</td><td class="py-1.5 text-right text-slate-500">{{ formatRupiah(r.balance) }}</td></tr>
                </tbody>
            </table>
        </Card>
    </AppLayout>
</template>
