<script setup lang="ts">
import { Badge, Button, Card, Input, Modal, PageHeader, Pagination, Select } from '@/components/ui';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatRupiah } from '@/lib/format';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps<{
    contracts: { data: any[]; links: any[] };
    filters: { kind?: string };
    projects: { id: number; code: string; title: string }[];
    vendors: { id: number; name: string; type: string }[];
    canManage: boolean;
    canPay: boolean;
}>();

const open = ref(false);
const form = useForm({
    project_id: '', vendor_id: '', kind: 'vendor', title: '', total_value: 0, fee_percent: 3,
    terms: [{ name: 'DP', percent: 50 }, { name: 'Termin 2', percent: 30 }, { name: 'Termin 3', percent: 15 }, { name: 'Pelunasan', percent: 5 }],
});
const addTerm = () => form.terms.push({ name: '', percent: 0 });
const submit = () => form.post('/contracts', { onSuccess: () => { open.value = false; form.reset(); } });
</script>

<template>
    <Head title="Kontrak & Termin" />
    <AppLayout>
        <PageHeader title="Kontrak & Termin" subtitle="Kontrak vendor / subkontraktor / fabrikasi / HPL / pengadaan">
            <Button v-if="canManage" size="sm" @click="open = true">+ Kontrak</Button>
        </PageHeader>
        <div class="grid gap-4 md:grid-cols-2">
            <Card v-for="c in contracts.data" :key="c.id">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <Link :href="`/contracts/${c.id}`" class="font-semibold hover:underline">{{ c.title }}</Link>
                        <p class="text-xs text-slate-500">{{ c.project?.title }} · {{ c.vendor?.name }}</p>
                    </div>
                    <Badge :tone="c.kind === 'vendor' ? 'blue' : c.kind === 'hpl' ? 'amber' : 'slate'">{{ c.kind }}</Badge>
                </div>
                <div class="mt-3 flex items-center justify-between text-sm">
                    <span class="text-slate-500">{{ (c.terms ?? []).length }} termin</span>
                    <span class="font-medium">{{ formatRupiah(c.total_value) }}</span>
                </div>
                <p class="mt-1 text-xs text-slate-500">Terbayar: {{ formatRupiah(c.paid_total ?? 0) }}</p>
            </Card>
            <p v-if="contracts.data.length === 0" class="rounded-xl border border-dashed border-slate-300 p-10 text-center text-sm text-slate-400 md:col-span-2">Belum ada kontrak.</p>
        </div>
        <Pagination :links="contracts.links" />

        <Modal :open="open" title="Kontrak Baru" @close="open = false">
            <form class="grid gap-3 sm:grid-cols-2" @submit.prevent="submit">
                <Select v-model="form.project_id" :options="projects.map((p) => ({ value: p.id, label: `${p.code} — ${p.title}` }))" placeholder="Proyek" required class="sm:col-span-2" />
                <Select v-model="form.vendor_id" :options="vendors.map((v) => ({ value: v.id, label: v.name }))" placeholder="Vendor" required />
                <Select v-model="form.kind" :options="[{ value: 'vendor', label: 'Vendor' }, { value: 'fabrikasi', label: 'Fabrikasi' }, { value: 'hpl', label: 'HPL' }, { value: 'banner', label: 'Banner' }, { value: 'pengadaan', label: 'Pengadaan' }]" />
                <Input v-model="form.title" placeholder="Judul kontrak" required class="sm:col-span-2" />
                <Input v-model.number="form.total_value" type="number" placeholder="Nilai kontrak" required />
                <Input v-model.number="form.fee_percent" type="number" step="0.01" placeholder="Fee %" />
                <div class="sm:col-span-2">
                    <p class="mb-1 text-xs font-medium text-slate-600">Termin</p>
                    <div v-for="(t, i) in form.terms" :key="i" class="mb-2 grid grid-cols-5 gap-2">
                        <Input v-model="t.name" placeholder="Nama termin" class="col-span-3" required />
                        <Input v-model.number="t.percent" type="number" step="0.01" placeholder="%" required />
                        <Button type="button" variant="outline" size="sm" @click="form.terms.splice(i, 1)">×</Button>
                    </div>
                    <Button type="button" variant="outline" size="sm" @click="addTerm">+ Termin</Button>
                </div>
                <Button type="submit" class="sm:col-span-2">Simpan Kontrak</Button>
            </form>
        </Modal>
    </AppLayout>
</template>
