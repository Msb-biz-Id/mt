<script setup lang="ts">
import { Badge, Button, Card, Input, PageHeader } from '@/components/ui';import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatRupiah } from '@/lib/format';import { Head, useForm } from '@inertiajs/vue3';
const props = defineProps<{ invoice: any; canManage: boolean }>();

const payForm = useForm({ date: new Date().toISOString().slice(0, 10), amount: 0, reference: '' });
const submitPay = () => payForm.post(`/invoices/${props.invoice.id}/pay`, { preserveScroll: true, onSuccess: () => payForm.reset('amount', 'reference') });
const approve = () => useForm({}).post(`/invoices/${props.invoice.id}/approve`, { preserveScroll: true });
</script>

<template>
    <Head :title="invoice.number" />
    <AppLayout>
        <PageHeader :title="`Invoice ${invoice.number}`" :subtitle="`${invoice.project?.title} · ${invoice.client?.name}`" back-href="/invoices">
            <Badge :tone="invoice.status === 'paid' ? 'green' : invoice.status === 'overdue' ? 'red' : 'blue'">{{ invoice.status }}</Badge>
            <a :href="`/invoices/${invoice.id}/pdf?download=1`" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium hover:bg-slate-50">Unduh PDF</a>
            <Button v-if="invoice.status !== 'approved'" variant="outline" size="sm" @click="approve">Approve</Button>
        </PageHeader>

        <Card :title="invoice.client?.name" :subtitle="`${invoice.project?.outlet?.name} · ${invoice.project?.outlet?.address}`">
            <div class="grid gap-4 text-sm sm:grid-cols-3">
                <div><p class="text-xs text-slate-500">Tanggal</p><p>{{ formatDate(invoice.issue_date) }}</p></div>
                <div><p class="text-xs text-slate-500">Jatuh Tempo</p><p>{{ formatDate(invoice.due_date) }}</p></div>
                <div><p class="text-xs text-slate-500">Klien</p><p>{{ invoice.client?.pic_name }}</p></div>
            </div>
        </Card>

        <Card class="mt-4" title="Item">
            <table class="w-full text-sm">
                <thead class="text-xs uppercase text-slate-500"><tr><th class="py-1 text-left">Uraian</th><th class="py-1 text-right">Vol</th><th class="py-1 text-right">Harga</th><th class="py-1 text-right">Total</th></tr></thead>
                <tbody>
                    <tr v-for="it in invoice.items" :key="it.id" class="border-t border-slate-100">
                        <td class="py-1.5">{{ it.name }}</td><td class="py-1.5 text-right">{{ it.volume }} {{ it.unit }}</td><td class="py-1.5 text-right">{{ formatRupiah(it.unit_price) }}</td><td class="py-1.5 text-right">{{ formatRupiah(it.total_price) }}</td>
                    </tr>
                </tbody>
            </table>
            <div class="mt-3 space-y-1 text-right text-sm">
                <p>Subtotal: <strong>{{ formatRupiah(invoice.subtotal) }}</strong></p>
                <p>Dibayar: <strong>{{ formatRupiah(invoice.paid_amount) }}</strong></p>
                <p>Sisa: <strong>{{ formatRupiah(Number(invoice.subtotal) - Number(invoice.paid_amount)) }}</strong></p>
            </div>
        </Card>

        <Card v-if="canManage" class="mt-4" title="Catat Pembayaran">
            <form class="grid gap-2 sm:grid-cols-4" @submit.prevent="submitPay">
                <Input v-model="payForm.date" type="date" required />
                <Input v-model.number="payForm.amount" type="number" min="1" placeholder="Nominal" required />
                <Input v-model="payForm.reference" placeholder="Referensi" />
                <Button type="submit" size="sm">Simpan Pembayaran</Button>
            </form>
        </Card>
    </AppLayout>
</template>
