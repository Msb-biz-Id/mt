<script setup lang="ts">
import { Badge, Button, Card, Input, PageHeader, Select } from '@/components/ui';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatRupiah } from '@/lib/format';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps<{ contract: any; canManage: boolean; canPay: boolean; cashAccounts: { id: number; name: string }[] }>();

const payForm = useForm({ date: new Date().toISOString().slice(0, 10), amount: 0, term_id: '', cash_account_id: '', reference: '', note: '' });
const submitPay = () => payForm.post(`/contracts/${props.contract.id}/pay`, { preserveScroll: true, onSuccess: () => payForm.reset('amount', 'reference', 'note') });
</script>

<template>
    <Head :title="contract.title" />
    <AppLayout>
        <PageHeader :title="contract.title" :subtitle="`${contract.project?.code} · ${contract.project?.title} · ${contract.vendor?.name}`" back-href="/contracts">
            <Badge>{{ contract.kind }}</Badge>
            <Badge :tone="contract.status === 'aktif' ? 'green' : 'slate'">{{ contract.status }}</Badge>
        </PageHeader>

        <Card title="Detail Kontrak">
            <dl class="grid gap-3 text-sm sm:grid-cols-3">
                <div><dt class="text-xs text-slate-500">Nilai Kontrak</dt><dd class="font-semibold">{{ formatRupiah(contract.total_value) }}</dd></div>
                <div><dt class="text-xs text-slate-500">Fee %</dt><dd>{{ contract.fee_percent }}%</dd></div>
                <div><dt class="text-xs text-slate-500">Disetujui</dt><dd>{{ formatDate(contract.approved_at) }}</dd></div>
                <div><dt class="text-xs text-slate-500">PIC Vendor</dt><dd>{{ contract.vendor?.pic_name ?? '-' }}</dd></div>
                <div><dt class="text-xs text-slate-500">Telepon</dt><dd>{{ contract.vendor?.phone ?? '-' }}</dd></div>
                <div><dt class="text-xs text-slate-500">Alamat</dt><dd>{{ contract.vendor?.address ?? '-' }}</dd></div>
            </dl>
        </Card>

        <Card class="mt-4" title="Termin Pembayaran">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-2 py-2 text-left">No</th><th class="px-2 py-2 text-left">Nama</th><th class="px-2 py-2 text-right">%</th><th class="px-2 py-2 text-right">Nominal</th></tr></thead>
                <tbody>
                    <tr v-for="t in contract.terms" :key="t.id" class="border-t border-slate-100"><td class="px-2 py-1.5">{{ t.sequence }}</td><td class="px-2 py-1.5">{{ t.name }}</td><td class="px-2 py-1.5 text-right">{{ t.percent }}%</td><td class="px-2 py-1.5 text-right">{{ formatRupiah(t.amount) }}</td></tr>
                </tbody>
            </table>
        </Card>

        <Card class="mt-4" title="Riwayat Pembayaran">
            <ul class="mb-4 space-y-1 text-sm">
                <li v-for="p in contract.payments" :key="p.id" class="flex justify-between border-t border-slate-100 pt-1.5"><span>{{ formatDate(p.date) }} · {{ p.term?.name ?? '-' }} · {{ p.reference }}</span><span>{{ formatRupiah(p.amount) }}</span></li>
                <li v-if="contract.payments.length === 0" class="text-slate-400">Belum ada pembayaran.</li>
            </ul>
            <form v-if="canPay" class="grid gap-2 sm:grid-cols-5" @submit.prevent="submitPay">
                <Input v-model="payForm.date" type="date" required />
                <Input v-model.number="payForm.amount" type="number" placeholder="Nominal" required />
                <Select v-model="payForm.term_id" :options="contract.terms.map((t: any) => ({ value: t.id, label: `${t.sequence}. ${t.name}` }))" placeholder="Termin (opsional)" />
                <Select v-model="payForm.cash_account_id" :options="cashAccounts.map((a) => ({ value: a.id, label: a.name }))" placeholder="Akun kas/bank" />
                <Input v-model="payForm.reference" placeholder="Referensi" />
                <Button type="submit" size="sm">Catat Pembayaran</Button>
            </form>
        </Card>
    </AppLayout>
</template>
