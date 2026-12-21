<script setup lang="ts">
import { Button, Card, Input, Modal, PageHeader, Select } from '@/components/ui';import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';import { ref } from 'vue';
defineProps<{ clients: any[]; vendors: any[]; categories: any[]; canManage: boolean }>();
const tab = ref<'clients' | 'vendors' | 'categories'>('clients');
const open = ref(false);
const editOpen = ref(false);
const editing = ref<any>(null);
const editForm = useForm({ name: '', pic_name: '', phone: '', email: '', type: 'subkontraktor', cost_group: 'bahan' });
const openEdit = (row: any) => { editing.value = row; editForm.name = row.name; editForm.pic_name = row.pic_name ?? ''; editForm.phone = row.phone ?? ''; editForm.email = row.email ?? ''; editForm.type = row.type ?? 'subkontraktor'; editForm.cost_group = row.cost_group ?? 'bahan'; editOpen.value = true; };
const submitEdit = () => { const url = tab.value === 'clients' ? `/master/clients/${editing.value.id}` : tab.value === 'vendors' ? `/master/vendors/${editing.value.id}` : `/master/categories/${editing.value.id}`; editForm.put(url, { onSuccess: () => { editOpen.value = false; } }); };
const removeRow = (row: any) => { const url = tab.value === 'clients' ? `/master/clients/${row.id}` : `/master/vendors/${row.id}`; if (confirm('Hapus data ini?')) useForm({}).delete(url, { preserveScroll: true }); };
const clientForm = useForm({ name: '', pic_name: '', phone: '', email: '', address: '', purchase_request_no: '' });
const vendorForm = useForm({ name: '', type: 'subkontraktor', pic_name: '', phone: '', email: '', address: '', npwp: '', category: '' });
const categoryForm = useForm({ code: '', name: '', type: 'keluar', cost_group: 'bahan' });
</script>

<template>
    <Head title="Master Data" />
    <AppLayout>
        <PageHeader title="Master Data" subtitle="Klien, vendor/mitra, kategori biaya">
            <Button v-if="canManage" size="sm" @click="open = true">+ Tambah</Button>
        </PageHeader>
        <div class="mb-4 flex gap-1 border-b border-slate-200">
            <button v-for="t in ['clients', 'vendors', 'categories']" :key="t" class="px-4 py-2 text-sm font-medium capitalize" :class="tab === t ? 'border-b-2 border-slate-900 text-slate-900' : 'text-slate-500'" @click="tab = t as any">{{ t }}</button>
        </div>

        <Card v-if="tab === 'clients'">
            <table class="w-full text-sm">
<thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-2 py-2 text-left">Nama</th><th class="px-2 py-2 text-left">PIC</th><th class="px-2 py-2 text-left">Telepon</th><th class="px-2 py-2 text-left">PR No</th><th class="px-2 py-2 text-center">Proyek</th><th class="px-2 py-2 text-right">Aksi</th></tr></thead>
                <tbody><tr v-for="c in clients" :key="c.id" class="border-t border-slate-100"><td class="px-2 py-1.5">{{ c.name }}</td><td class="px-2 py-1.5">{{ c.pic_name }}</td><td class="px-2 py-1.5">{{ c.phone }}</td><td class="px-2 py-1.5">{{ c.purchase_request_no }}</td><td class="px-2 py-1.5 text-center">{{ c.projects_count }}</td><td class="px-2 py-1.5 text-right"><button v-if="canManage" class="text-xs underline" @click="openEdit(c)">Edit</button> <button v-if="canManage" class="text-xs text-red-600 underline" @click="removeRow(c)">Hapus</button></td></tr></tbody>
            </table>
        </Card>
        <Card v-if="tab === 'vendors'">
            <table class="w-full text-sm">
<thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-2 py-2 text-left">Nama</th><th class="px-2 py-2 text-left">Tipe</th><th class="px-2 py-2 text-left">PIC</th><th class="px-2 py-2 text-left">Telepon</th><th class="px-2 py-2 text-center">Kontrak</th><th class="px-2 py-2 text-right">Aksi</th></tr></thead>
                <tbody><tr v-for="v in vendors" :key="v.id" class="border-t border-slate-100"><td class="px-2 py-1.5">{{ v.name }}</td><td class="px-2 py-1.5">{{ v.type }}</td><td class="px-2 py-1.5">{{ v.pic_name }}</td><td class="px-2 py-1.5">{{ v.phone }}</td><td class="px-2 py-1.5 text-center">{{ v.contracts_count }}</td><td class="px-2 py-1.5 text-right"><button v-if="canManage" class="text-xs underline" @click="openEdit(v)">Edit</button> <button v-if="canManage" class="text-xs text-red-600 underline" @click="removeRow(v)">Hapus</button></td></tr></tbody>
            </table>
        </Card>
        <Card v-if="tab === 'categories'">
            <table class="w-full text-sm">
<thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-2 py-2 text-left">Kode</th><th class="px-2 py-2 text-left">Nama</th><th class="px-2 py-2 text-left">Tipe</th><th class="px-2 py-2 text-left">Grup</th><th class="px-2 py-2 text-right">Aksi</th></tr></thead>
                <tbody><tr v-for="c in categories" :key="c.id" class="border-t border-slate-100"><td class="px-2 py-1.5 font-mono">{{ c.code }}</td><td class="px-2 py-1.5">{{ c.name }}</td><td class="px-2 py-1.5">{{ c.type }}</td><td class="px-2 py-1.5">{{ c.cost_group }}</td><td class="px-2 py-1.5 text-right"><button v-if="canManage" class="text-xs underline" @click="openEdit(c)">Edit</button></td></tr></tbody>
            </table>
        </Card>

        <Modal :open="open" :title="`Tambah ${tab}`" @close="open = false">
            <form v-if="tab === 'clients'" class="grid gap-3" @submit.prevent="clientForm.post('/master/clients', { onSuccess: () => { open = false; clientForm.reset(); } })">
                <Input v-model="clientForm.name" placeholder="Nama klien" required /><Input v-model="clientForm.pic_name" placeholder="PIC" /><Input v-model="clientForm.phone" placeholder="Telepon" /><Input v-model="clientForm.email" placeholder="Email" /><Input v-model="clientForm.purchase_request_no" placeholder="PR No" /><Button type="submit">Simpan</Button>
            </form>
            <form v-else-if="tab === 'vendors'" class="grid gap-3" @submit.prevent="vendorForm.post('/master/vendors', { onSuccess: () => { open = false; vendorForm.reset(); } })">
                <Input v-model="vendorForm.name" placeholder="Nama vendor" required />
                <Select v-model="vendorForm.type" :options="['subkontraktor', 'supplier', 'fabricator', 'hpl', 'banner', 'tenaga'].map((t) => ({ value: t, label: t }))" />
                <Input v-model="vendorForm.pic_name" placeholder="PIC" /><Input v-model="vendorForm.phone" placeholder="Telepon" /><Button type="submit">Simpan</Button>
            </form>
            <form v-else class="grid gap-3" @submit.prevent="categoryForm.post('/master/categories', { onSuccess: () => { open = false; categoryForm.reset(); } })">
                <Input v-model="categoryForm.code" placeholder="Kode" required /><Input v-model="categoryForm.name" placeholder="Nama kategori" required />
                <Select v-model="categoryForm.type" :options="[{ value: 'keluar', label: 'Keluar' }, { value: 'masuk', label: 'Masuk' }]" />
                <Select v-model="categoryForm.cost_group" :options="['bahan', 'upah', 'alat', 'subkon', 'overhead'].map((t) => ({ value: t, label: t }))" />
                <Button type="submit">Simpan</Button>
            </form>
        </Modal>
        <Modal :open="editOpen" title="Edit Data" @close="editOpen = false">
            <form class="grid gap-3" @submit.prevent="submitEdit">
                <Input v-model="editForm.name" placeholder="Nama" required />
                <template v-if="tab === 'clients' || tab === 'vendors'"><Input v-model="editForm.pic_name" placeholder="PIC" /><Input v-model="editForm.phone" placeholder="Telepon" /><Input v-model="editForm.email" placeholder="Email" /></template>
                <Select v-if="tab === 'vendors'" v-model="editForm.type" :options="['subkontraktor', 'supplier', 'fabricator', 'hpl', 'banner', 'tenaga'].map((t) => ({ value: t, label: t }))" />
                <Select v-if="tab === 'categories'" v-model="editForm.cost_group" :options="['bahan', 'upah', 'alat', 'subkon', 'overhead'].map((t) => ({ value: t, label: t }))" />
                <Button type="submit">Simpan Perubahan</Button>
            </form>
        </Modal>
    </AppLayout>
</template>
