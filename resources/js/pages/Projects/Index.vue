<script setup lang="ts">
import { Badge, Button, Card, Input, Modal, PageHeader, Pagination, Select } from '@/components/ui';import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatRupiah } from '@/lib/format';import { Head, Link, router, useForm } from '@inertiajs/vue3';import { ref, watch } from 'vue';
const props = defineProps<{
    projects: { data: { id: number; code: string; title: string; procurement_type: string; status: string; start_date?: string; rab_total?: string; hpp_total?: string; outlet?: { name: string }; client?: { name: string } }[]; links: { url: string | null; label: string; active: boolean }[] };
    filters: { type?: string; outlet_id?: string; search?: string };
    outlets: { id: number; name: string; code: string }[];
    clients: { id: number; name: string }[];
    canManage: boolean;
}>();

const search = ref(props.filters.search ?? '');
const type = ref(props.filters.type ?? '');
const outletId = ref(props.filters.outlet_id ?? '');
watch([search, type, outletId], () => router.get('/projects', { search: search.value, type: type.value, outlet_id: outletId.value }, { preserveState: true, replace: true }));

const open = ref(false);
const form = useForm({ outlet_id: '', procurement_type: 'baru', title: '', client_id: '', scope_area: '', start_date: '', end_date: '', fee_percent: 3, margin_percent: 3 });
const submit = () => form.post('/projects', { onSuccess: () => { open.value = false; form.reset(); } });
</script>

<template>
    <Head title="Proyek" />
    <AppLayout>
        <PageHeader title="Proyek" subtitle="Pengadaan per outlet: Baru, Renovasi, dan Pengadaan">
            <Button v-if="canManage" size="sm" @click="open = true">+ Proyek Baru</Button>
        </PageHeader>

        <div class="mb-4 grid gap-2 sm:grid-cols-3">
            <Input v-model="search" placeholder="Cari proyek..." />
            <Select v-model="type" :options="[{ value: 'baru', label: 'Pembangunan Baru' }, { value: 'renovasi', label: 'Renovasi' }, { value: 'pengadaan', label: 'Pengadaan' }]" placeholder="Semua Jenis" />
            <Select v-model="outletId" :options="outlets.map((o) => ({ value: o.id, label: `${o.code} — ${o.name}` }))" placeholder="Semua Outlet" />
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <Card v-for="p in projects.data" :key="p.id">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <Link :href="`/projects/${p.id}`" class="font-semibold text-slate-900 hover:underline">{{ p.title }}</Link>
                        <p class="text-xs text-slate-500">{{ p.code }} · {{ p.outlet?.name }} · {{ p.client?.name }}</p>
                    </div>
                    <Badge :tone="p.procurement_type === 'baru' ? 'blue' : p.procurement_type === 'renovasi' ? 'amber' : 'slate'">{{ p.procurement_type }}</Badge>
                </div>
                <div class="mt-3 flex items-center justify-between text-sm">
                    <span class="text-slate-500">{{ formatDate(p.start_date) }}</span>
                    <span class="font-medium">{{ formatRupiah(Number(p.rab_total) > 0 ? p.rab_total : p.hpp_total) }}</span>
                </div>
            </Card>
        </div>
        <p v-if="projects.data.length === 0" class="rounded-xl border border-dashed border-slate-300 p-10 text-center text-sm text-slate-400">Belum ada proyek.</p>
        <Pagination :links="projects.links" />

        <Modal :open="open" title="Proyek Baru" @close="open = false">
            <form class="grid gap-3 sm:grid-cols-2" @submit.prevent="submit">
                <Select v-model="form.outlet_id" :options="outlets.map((o) => ({ value: o.id, label: `${o.code} — ${o.name}` }))" placeholder="Pilih outlet" class="sm:col-span-2" />
                <Select v-model="form.procurement_type" :options="[{ value: 'baru', label: 'Pembangunan Baru' }, { value: 'renovasi', label: 'Renovasi' }, { value: 'pengadaan', label: 'Pengadaan' }]" />
                <Select v-model="form.client_id" :options="clients.map((c) => ({ value: c.id, label: c.name }))" placeholder="Pilih klien" />
                <Input v-model="form.title" placeholder="Judul proyek" class="sm:col-span-2" required />
                <Input v-model="form.scope_area" placeholder="Area (untuk renovasi)" class="sm:col-span-2" />
                <Input v-model="form.start_date" type="date" />
                <Input v-model="form.end_date" type="date" />
                <Input v-model="form.fee_percent" type="number" step="0.01" placeholder="Fee %" />
                <Input v-model="form.margin_percent" type="number" step="0.01" placeholder="Margin %" />
                <div class="sm:col-span-2 flex justify-end gap-2">
                    <Button variant="outline" @click="open = false">Batal</Button>
                    <Button type="submit" :disabled="form.processing">Simpan</Button>
                </div>
            </form>
        </Modal>
    </AppLayout>
</template>
