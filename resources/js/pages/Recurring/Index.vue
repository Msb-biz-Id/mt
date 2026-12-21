<script setup lang="ts">
import { Badge, Button, Input, Modal, PageHeader, Select } from '@/components/ui';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatRupiah } from '@/lib/format';
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps<{
    items: any[];
    projects: { id: number; code: string; title: string }[];
    categories: { id: number; name: string }[];
    cashAccounts: { id: number; name: string }[];
    canManage: boolean;
}>();

const open = ref(false);
const form = useForm({ name: '', project_id: '', category_id: '', cash_account_id: '', amount: 0, frequency: 'monthly', next_run_date: new Date().toISOString().slice(0, 10), notes: '' });
const submit = () => form.post('/recurring', { onSuccess: () => { open.value = false; form.reset(); } });
const toggle = (id: number) => useForm({}).post(`/recurring/${id}/toggle`, { preserveScroll: true });
const run = () => useForm({}).post('/recurring/run', { preserveScroll: true });
</script>

<template>
    <Head title="Biaya Rutin" />
    <AppLayout>
        <PageHeader title="Biaya Rutin" subtitle="Sewa kendaraan, gaji, langganan — transaksi otomatis sesuai jadwal">
            <Button v-if="canManage" variant="outline" size="sm" @click="run">Jalankan Jatuh Tempo</Button>
            <Button v-if="canManage" size="sm" @click="open = true">+ Biaya Rutin</Button>
        </PageHeader>
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-3 py-2 text-left">Nama</th><th class="px-3 py-2 text-left">Proyek</th><th class="px-3 py-2 text-left">Kategori</th><th class="px-3 py-2 text-right">Nominal</th><th class="px-3 py-2 text-left">Frekuensi</th><th class="px-3 py-2 text-left">Jatuh Tempo</th><th class="px-3 py-2 text-center">Status</th><th /></tr></thead>
                <tbody>
                    <tr v-for="i in items" :key="i.id" class="border-t border-slate-100">
                        <td class="px-3 py-2">{{ i.name }}</td><td class="px-3 py-2">{{ i.project?.title ?? 'Kantor' }}</td><td class="px-3 py-2">{{ i.category?.name }}</td><td class="px-3 py-2 text-right">{{ formatRupiah(i.amount) }}</td>
                        <td class="px-3 py-2">{{ i.frequency }}</td><td class="px-3 py-2">{{ formatDate(i.next_run_date) }}</td><td class="px-3 py-2 text-center"><Badge :tone="i.is_active ? 'green' : 'slate'">{{ i.is_active ? 'aktif' : 'nonaktif' }}</Badge></td>
                        <td class="px-3 py-2 text-right"><Button v-if="canManage" size="sm" variant="outline" @click="toggle(i.id)">{{ i.is_active ? 'Nonaktifkan' : 'Aktifkan' }}</Button></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Modal :open="open" title="Biaya Rutin Baru" @close="open = false">
            <form class="grid gap-3 sm:grid-cols-2" @submit.prevent="submit">
                <Input v-model="form.name" placeholder="Nama biaya" required class="sm:col-span-2" />
                <Select v-model="form.project_id" :options="projects.map((p) => ({ value: p.id, label: p.title }))" placeholder="Kantor / non-proyek" class="sm:col-span-2" />
                <Select v-model="form.category_id" :options="categories.map((c) => ({ value: c.id, label: c.name }))" placeholder="Kategori" required />
                <Select v-model="form.cash_account_id" :options="cashAccounts.map((a) => ({ value: a.id, label: a.name }))" placeholder="Akun kas/bank" required />
                <Input v-model.number="form.amount" type="number" placeholder="Nominal" required />
                <Select v-model="form.frequency" :options="[{ value: 'weekly', label: 'Mingguan' }, { value: 'monthly', label: 'Bulanan' }, { value: 'yearly', label: 'Tahunan' }]" />
                <Input v-model="form.next_run_date" type="date" required class="sm:col-span-2" />
                <Button type="submit" class="sm:col-span-2">Simpan</Button>
            </form>
        </Modal>
    </AppLayout>
</template>
