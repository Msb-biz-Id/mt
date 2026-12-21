<script setup lang="ts">
import { Card, Input, PageHeader } from '@/components/ui';import AppLayout from '@/layouts/AppLayout.vue';
import { formatRupiah } from '@/lib/format';import { Head, router } from '@inertiajs/vue3';import { ref } from 'vue';
const props = defineProps<{ rows: any[]; totals: { debit: number; credit: number }; filters: { start?: string; end?: string } }>();
const start = ref(props.filters.start ?? '');
const end = ref(props.filters.end ?? '');
const apply = () => router.get('/accounting/reports/trial-balance', { start: start.value, end: end.value }, { preserveState: true });
</script>

<template>
    <Head title="Neraca Saldo" />
    <AppLayout>
        <PageHeader title="Neraca Saldo (Trial Balance)" subtitle="Saldo debit/kredit per akun" />
        <div class="mb-4 flex flex-wrap items-center gap-2"><Input v-model="start" type="date" class="w-40" /><Input v-model="end" type="date" class="w-40" /><button class="rounded-lg bg-slate-900 px-3 py-1.5 text-sm text-white" @click="apply">Terapkan</button></div>
        <Card>
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-2 py-2 text-left">Kode</th><th class="px-2 py-2 text-left">Akun</th><th class="px-2 py-2 text-right">Debit</th><th class="px-2 py-2 text-right">Kredit</th><th class="px-2 py-2 text-right">Saldo</th></tr></thead>
                <tbody>
                    <tr v-for="r in rows" :key="r.code" class="border-t border-slate-100"><td class="px-2 py-1.5 font-mono">{{ r.code }}</td><td class="px-2 py-1.5">{{ r.name }}</td><td class="px-2 py-1.5 text-right">{{ formatRupiah(r.debit) }}</td><td class="px-2 py-1.5 text-right">{{ formatRupiah(r.credit) }}</td><td class="px-2 py-1.5 text-right">{{ formatRupiah(r.balance) }}</td></tr>
                </tbody>
                <tfoot class="border-t-2 border-slate-200 font-semibold"><tr><td colspan="2" class="px-2 py-2">TOTAL</td><td class="px-2 py-2 text-right">{{ formatRupiah(totals.debit) }}</td><td class="px-2 py-2 text-right">{{ formatRupiah(totals.credit) }}</td><td class="px-2 py-2 text-right" :class="Math.round(totals.debit) === Math.round(totals.credit) ? 'text-emerald-600' : 'text-red-600'">{{ Math.round(totals.debit) === Math.round(totals.credit) ? 'Seimbang' : 'Tidak seimbang' }}</td></tr></tfoot>
            </table>
        </Card>
    </AppLayout>
</template>
