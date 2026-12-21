<script setup lang="ts">
import { Button, Input, Modal, PageHeader, Select, StatCard } from '@/components/ui';import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatRupiah } from '@/lib/format';import { Head, useForm } from '@inertiajs/vue3';import { ref } from 'vue';
const props = defineProps<{ bills: any; aging: any; vendors: any[]; projects: any[]; canManage: boolean }>();

const { bills, aging, vendors, projects, canManage } = props;
const open = ref(false);
const form = useForm({ vendor_id: '', project_id: '', number: '', bill_date: new Date().toISOString().slice(0, 10), due_date: new Date().toISOString().slice(0, 10), amount: 0, notes: '' });
const payOpen = ref(false);
const activeBill = ref<any>(null);
const payForm = useForm({ date: new Date().toISOString().slice(0, 10), amount: 0, reference: '' });
const openPay = (b: any) => { activeBill.value = b; payForm.amount = Number(b.amount) - Number(b.paid_amount); payOpen.value = true; };
</script>

<template>
    <Head title="Hutang Supplier" />
    <AppLayout>
        <PageHeader title="Hutang Supplier (AP)" subtitle="Posisi hutang per supplier, jatuh tempo & aging">
            <Button v-if="canManage" size="sm" @click="open = true">+ Tagihan Vendor</Button>
        </PageHeader>
        <div class="grid gap-4 sm:grid-cols-3">
            <StatCard label="Belum Jatuh Tempo" :value="formatRupiah(aging?.current)" tone="green" />
            <StatCard label="Overdue 1–30 Hari" :value="formatRupiah(aging?.d30)" tone="amber" />
            <StatCard label="Overdue > 30 Hari" :value="formatRupiah(aging?.d60)" tone="red" />
        </div>
        <div class="mt-4 overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-3 py-2 text-left">No</th><th class="px-3 py-2 text-left">Vendor</th><th class="px-3 py-2 text-left">Proyek</th><th class="px-3 py-2 text-left">Jatuh Tempo</th><th class="px-3 py-2 text-right">Nominal</th><th class="px-3 py-2 text-right">Sisa</th><th class="px-3 py-2 text-center">Status</th><th /></tr></thead>
                <tbody>
                    <tr v-for="b in bills.data" :key="b.id" class="border-t border-slate-100">
                        <td class="px-3 py-2">{{ b.number }}</td><td class="px-3 py-2">{{ b.vendor?.name }}</td><td class="px-3 py-2">{{ b.project?.code }}</td><td class="px-3 py-2">{{ formatDate(b.due_date) }}</td><td class="px-3 py-2 text-right">{{ formatRupiah(b.amount) }}</td><td class="px-3 py-2 text-right">{{ formatRupiah(b.remaining) }}</td><td class="px-3 py-2 text-center">{{ b.status }}</td>
                        <td class="px-3 py-2 text-right"><Button v-if="canManage && b.status !== 'paid'" size="sm" variant="outline" @click="openPay(b)">Bayar</Button></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Modal :open="open" title="Tagihan Vendor Baru" @close="open = false">
            <form class="grid gap-3 sm:grid-cols-2" @submit.prevent="form.post('/payables', { onSuccess: () => { open = false; form.reset(); } })">
                <Select v-model="form.vendor_id" :options="vendors.map((v) => ({ value: v.id, label: v.name }))" placeholder="Vendor" required />
                <Select v-model="form.project_id" :options="projects.map((p) => ({ value: p.id, label: p.code }))" placeholder="Proyek (opsional)" />
                <Input v-model="form.number" placeholder="No. tagihan" required />
                <Input v-model.number="form.amount" type="number" placeholder="Nominal" required />
                <Input v-model="form.bill_date" type="date" required />
                <Input v-model="form.due_date" type="date" required />
                <Button type="submit" class="sm:col-span-2">Simpan</Button>
            </form>
        </Modal>

        <Modal :open="payOpen" title="Bayar Tagihan" @close="payOpen = false">
            <form class="grid gap-3 sm:grid-cols-2" @submit.prevent="payForm.post(`/payables/${activeBill?.id}/pay`, { onSuccess: () => { payOpen = false; payForm.reset(); } })">
                <Input v-model="payForm.date" type="date" required />
                <Input v-model.number="payForm.amount" type="number" required />
                <Input v-model="payForm.reference" placeholder="Referensi" class="sm:col-span-2" />
                <Button type="submit" class="sm:col-span-2">Catat Pembayaran</Button>
            </form>
        </Modal>
    </AppLayout>
</template>
