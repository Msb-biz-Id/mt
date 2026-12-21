<script setup lang="ts">
import { Badge, Button, Card, Input, Modal, PageHeader, Select } from '@/components/ui';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatRupiah } from '@/lib/format';
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps<{ periods: any[]; assets: any[]; depreciations: any[]; taxes: any[]; canClose: boolean; canManageTaxAsset: boolean }>();
const assetOpen = ref(false);
const taxOpen = ref(false);
const periodOpen = ref(false);

const assetForm = useForm({ code: '', name: '', category: '', acquisition_date: new Date().toISOString().slice(0, 10), acquisition_cost: 0, salvage_value: 0, useful_life_months: 60 });
const taxForm = useForm({ code: '', name: '', rate_percent: 11, type: 'ppn_keluaran' });
const periodForm = useForm({ name: '', start_date: '', end_date: '' });

const closePeriod = (id: number) => useForm({}).post(`/accounting/periods/${id}/close`, { preserveScroll: true });
const reopenPeriod = (id: number) => useForm({}).post(`/accounting/periods/${id}/reopen`, { preserveScroll: true });
const runDep = (id: number) => useForm({}).post(`/accounting/periods/${id}/depreciation`, { preserveScroll: true });
</script>

<template>
    <Head title="Periode, Aset Tetap & Pajak" />
    <AppLayout>
        <PageHeader title="Periode Akuntansi, Aset Tetap & Pajak" subtitle="Tutup buku, penyusutan, pajak">
            <Button v-if="canClose" variant="outline" size="sm" @click="periodOpen = true">+ Periode</Button>
            <Button v-if="canManageTaxAsset" variant="outline" size="sm" @click="assetOpen = true">+ Aset Tetap</Button>
            <Button v-if="canManageTaxAsset" size="sm" @click="taxOpen = true">+ Pajak</Button>
        </PageHeader>

        <div class="grid gap-4 lg:grid-cols-2">
            <Card title="Periode Akuntansi">
                <ul class="space-y-2 text-sm">
                    <li v-for="p in periods" :key="p.id" class="border-t border-slate-100 pt-2">
                        <div class="flex items-center justify-between">
                            <span>{{ p.name }} ({{ formatDate(p.start_date) }} – {{ formatDate(p.end_date) }})</span>
                            <Badge :tone="p.status === 'closed' ? 'red' : 'green'">{{ p.status }}</Badge>
                        </div>
                        <div v-if="canClose" class="mt-2 flex flex-wrap gap-2">
                            <Button v-if="p.status !== 'closed'" size="sm" @click="closePeriod(p.id)">Tutup Buku</Button>
                            <Button v-else size="sm" variant="outline" @click="reopenPeriod(p.id)">Buka Kembali</Button>
                            <Button v-if="p.status !== 'closed' && canManageTaxAsset" size="sm" variant="secondary" @click="runDep(p.id)">Proses Penyusutan</Button>
                        </div>
                    </li>
                    <li v-if="periods.length === 0" class="text-slate-400">Belum ada periode.</li>
                </ul>
            </Card>
            <Card title="Aset Tetap">
                <ul class="space-y-2 text-sm">
                    <li v-for="a in assets" :key="a.id" class="flex justify-between border-t border-slate-100 pt-2">
                        <div><span>{{ a.code }} — {{ a.name }}</span><p class="text-xs text-slate-500">{{ formatDate(a.acquisition_date) }} · {{ a.useful_life_months }} bulan</p></div>
                        <div class="text-right"><span>{{ formatRupiah(a.book_value) }}</span><p class="text-xs text-slate-500">akum. {{ formatRupiah(a.accumulated_depreciation) }}</p></div>
                    </li>
                    <li v-if="assets.length === 0" class="text-slate-400">Belum ada aset.</li>
                </ul>
            </Card>
        </div>

        <Card class="mt-4" title="Pajak">
            <ul class="space-y-1 text-sm">
                <li v-for="t in taxes" :key="t.id" class="flex justify-between border-t border-slate-100 pt-2"><span>{{ t.code }} — {{ t.name }} ({{ t.type }})</span><span>{{ t.rate_percent }}%</span></li>
            </ul>
        </Card>

        <Card class="mt-4" title="Riwayat Penyusutan">
            <ul class="space-y-1 text-sm">
                <li v-for="d in depreciations" :key="d.id" class="flex justify-between border-t border-slate-100 pt-2"><span>{{ d.asset?.name }} · {{ formatDate(d.date) }}</span><span>{{ formatRupiah(d.amount) }}</span></li>
                <li v-if="depreciations.length === 0" class="text-slate-400">Belum ada penyusutan.</li>
            </ul>
        </Card>

        <Modal :open="assetOpen" title="Aset Tetap Baru" @close="assetOpen = false">
            <form class="grid gap-3 sm:grid-cols-2" @submit.prevent="assetForm.post('/accounting/assets', { onSuccess: () => { assetOpen = false; assetForm.reset(); } })">
                <Input v-model="assetForm.code" placeholder="Kode aset" required />
                <Input v-model="assetForm.name" placeholder="Nama aset" required />
                <Input v-model="assetForm.category" placeholder="Kategori" />
                <Input v-model="assetForm.acquisition_date" type="date" required />
                <Input v-model.number="assetForm.acquisition_cost" type="number" placeholder="Harga perolehan" required />
                <Input v-model.number="assetForm.salvage_value" type="number" placeholder="Nilai sisa" />
                <Input v-model.number="assetForm.useful_life_months" type="number" placeholder="Umur manfaat (bulan)" required />
                <Button type="submit" class="sm:col-span-2">Simpan</Button>
            </form>
        </Modal>

        <Modal :open="taxOpen" title="Pajak Baru" @close="taxOpen = false">
            <form class="grid gap-3" @submit.prevent="taxForm.post('/accounting/taxes', { onSuccess: () => { taxOpen = false; taxForm.reset(); } })">
                <Input v-model="taxForm.code" placeholder="Kode pajak" required />
                <Input v-model="taxForm.name" placeholder="Nama pajak" required />
                <Input v-model.number="taxForm.rate_percent" type="number" step="0.01" placeholder="Tarif %" required />
                <Select v-model="taxForm.type" :options="[{ value: 'ppn_keluaran', label: 'PPN Keluaran' }, { value: 'ppn_masukan', label: 'PPN Masukan' }, { value: 'pph', label: 'PPh' }]" />
                <Button type="submit">Simpan</Button>
            </form>
        </Modal>

        <Modal :open="periodOpen" title="Periode Baru" @close="periodOpen = false">
            <form class="grid gap-3" @submit.prevent="periodForm.post('/accounting/periods', { onSuccess: () => { periodOpen = false; periodForm.reset(); } })">
                <Input v-model="periodForm.name" placeholder="Nama periode (mis. Desember 2026)" required />
                <Input v-model="periodForm.start_date" type="date" required />
                <Input v-model="periodForm.end_date" type="date" required />
                <Button type="submit">Simpan</Button>
            </form>
        </Modal>
    </AppLayout>
</template>
