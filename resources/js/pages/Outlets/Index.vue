<script setup lang="ts">
import { Badge, Button, Input, Modal, PageHeader, Pagination, Select } from '@/components/ui';import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';import { ref, watch } from 'vue';
interface OutletRow {
    id: number; code: string; name: string; city?: string; province?: string; status: string; phone?: string;
    baru_count: number; renovasi_count: number; pengadaan_count: number; total_nilai?: number;
}

const props = defineProps<{
    outlets: { data: OutletRow[]; links: { url: string | null; label: string; active: boolean }[] };
    filters: { search?: string; city?: string; status?: string; sort?: string; dir?: string };
    cities: string[];
    canManage: boolean;
}>();

const search = ref(props.filters.search ?? '');
const city = ref(props.filters.city ?? '');
const status = ref(props.filters.status ?? '');
const sort = ref(props.filters.sort ?? 'name');
const dir = ref(props.filters.dir ?? 'asc');
const view = ref<'grid' | 'list'>('grid');
const open = ref(false);

const form = useForm({
    code: '', name: '', legal_name: '', brand: '', address: '', city: '', district: '', province: '',
    postal_code: '', phone: '', email: '', manager_name: '', pic_name: '', outlet_type: 'cabang', status: 'aktif',
});

const applyFilters = () => router.get('/outlets', { search: search.value, city: city.value, status: status.value, sort: sort.value, dir: dir.value }, { preserveState: true, replace: true });
watch([search, city, status, sort, dir], () => applyFilters());

const toggleSort = (field: string) => { sort.value = field; dir.value = dir.value === 'asc' ? 'desc' : 'asc'; };

const submit = () => form.post('/outlets', { onSuccess: () => { open.value = false; form.reset(); } });
</script>

<template>
    <Head title="Outlet" />
    <AppLayout>
        <PageHeader title="Outlet" subtitle="Daftar outlet & riwayat pengadaan (Baru / Renovasi / Pengadaan)">
            <Button variant="outline" size="sm" @click="view = view === 'grid' ? 'list' : 'grid'">Mode {{ view === 'grid' ? 'List' : 'Grid' }}</Button>
            <Button v-if="canManage" size="sm" @click="open = true">+ Tambah Outlet</Button>
        </PageHeader>

        <div class="mb-4 grid gap-2 sm:grid-cols-4">
            <Input v-model="search" placeholder="Cari nama/kode/kota..." />
            <Select v-model="city" :options="cities.map((c) => ({ value: c, label: c }))" placeholder="Semua Kota" />
            <Select v-model="status" :options="[{ value: 'aktif', label: 'Aktif' }, { value: 'renovasi', label: 'Renovasi' }, { value: 'tutup', label: 'Tutup' }]" placeholder="Semua Status" />
            <div class="flex gap-2">
                <Button variant="outline" size="sm" class="flex-1" @click="toggleSort('renovasi_count')">Sort Renovasi</Button>
                <Button variant="outline" size="sm" class="flex-1" @click="toggleSort('pengadaan_count')">Sort Pengadaan</Button>
            </div>
        </div>

        <div v-if="view === 'grid'" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <Link v-for="o in outlets.data" :key="o.id" :href="`/outlets/${o.id}`" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm transition hover:border-slate-400">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-xs font-medium text-slate-500">{{ o.code }}</p>
                        <h3 class="font-semibold text-slate-900">{{ o.name }}</h3>
                        <p class="text-xs text-slate-500">{{ o.city }}, {{ o.province }}</p>
                    </div>
                    <Badge :tone="o.status === 'aktif' ? 'green' : o.status === 'renovasi' ? 'amber' : 'slate'">{{ o.status }}</Badge>
                </div>
                <div class="mt-3 flex flex-wrap gap-1.5">
                    <Badge tone="blue">Baru: {{ o.baru_count }}×</Badge>
                    <Badge tone="amber">Renovasi: {{ o.renovasi_count }}×</Badge>
                    <Badge>Pengadaan: {{ o.pengadaan_count }}×</Badge>
                </div>
            </Link>
        </div>

        <div v-else class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr><th class="px-3 py-2 text-left">Kode</th><th class="px-3 py-2 text-left">Nama</th><th class="px-3 py-2 text-left">Kota</th><th class="px-3 py-2 text-center">Baru</th><th class="px-3 py-2 text-center">Renovasi</th><th class="px-3 py-2 text-center">Pengadaan</th><th class="px-3 py-2 text-left">Status</th></tr>
                </thead>
                <tbody>
                    <tr v-for="o in outlets.data" :key="o.id" class="border-t border-slate-100 hover:bg-slate-50">
                        <td class="px-3 py-2">{{ o.code }}</td>
                        <td class="px-3 py-2"><Link :href="`/outlets/${o.id}`" class="font-medium hover:underline">{{ o.name }}</Link></td>
                        <td class="px-3 py-2">{{ o.city }}</td>
                        <td class="px-3 py-2 text-center">{{ o.baru_count }}×</td>
                        <td class="px-3 py-2 text-center">{{ o.renovasi_count }}×</td>
                        <td class="px-3 py-2 text-center">{{ o.pengadaan_count }}×</td>
                        <td class="px-3 py-2">{{ o.status }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <p v-if="outlets.data.length === 0" class="rounded-xl border border-dashed border-slate-300 p-10 text-center text-sm text-slate-400">Belum ada outlet.</p>
        <Pagination :links="outlets.links" />

        <Modal :open="open" title="Tambah Outlet" @close="open = false">
            <form class="grid gap-3 sm:grid-cols-2" @submit.prevent="submit">
                <Input v-model="form.code" placeholder="Kode (mis. JKT-01)" required />
                <Input v-model="form.name" placeholder="Nama outlet" required />
                <Input v-model="form.brand" placeholder="Brand" />
                <Input v-model="form.legal_name" placeholder="Nama legal" />
                <Input v-model="form.address" placeholder="Alamat" class="sm:col-span-2" />
                <Input v-model="form.city" placeholder="Kota" />
                <Input v-model="form.province" placeholder="Provinsi" />
                <Input v-model="form.phone" placeholder="Telepon" />
                <Input v-model="form.manager_name" placeholder="Manajer" />
                <Select v-model="form.outlet_type" :options="[{ value: 'pusat', label: 'Pusat' }, { value: 'cabang', label: 'Cabang' }, { value: 'mitra', label: 'Mitra' }]" />
                <Select v-model="form.status" :options="[{ value: 'aktif', label: 'Aktif' }, { value: 'renovasi', label: 'Renovasi' }, { value: 'tutup', label: 'Tutup' }]" />
                <div class="sm:col-span-2 flex justify-end gap-2">
                    <Button variant="outline" @click="open = false">Batal</Button>
                    <Button type="submit" :disabled="form.processing">Simpan</Button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>
