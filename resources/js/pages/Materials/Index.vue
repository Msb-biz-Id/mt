<script setup lang="ts">
import { Button, Card, Input, PageHeader, Select } from '@/components/ui';import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
const props = defineProps<{ materials: any[]; stocks: any[]; pendingRequests: any[]; projects: any[]; canApprove: boolean }>();

const { materials, stocks, pendingRequests, projects, canApprove } = props;
const form = useForm({ material_id: '', project_id: '', date: new Date().toISOString().slice(0, 10), type: 'purchase', qty: 1, unit_cost: 0, notes: '' });
const submit = () => form.post('/materials/transactions', { preserveScroll: true, onSuccess: () => form.reset('qty', 'unit_cost', 'notes') });
const approve = (id: number) => useForm({}).post(`/materials/transactions/${id}/approve`, { preserveScroll: true });
</script>

<template>
    <Head title="Material Control" />
    <AppLayout>
        <PageHeader title="Material Control" subtitle="Qty dibeli vs terpakai vs sisa per proyek" />
        <Card title="Catat Transaksi Material">
            <form class="grid gap-2 sm:grid-cols-6" @submit.prevent="submit">
                <Select v-model="form.material_id" :options="materials.map((m) => ({ value: m.id, label: `${m.name} (${m.unit})` }))" placeholder="Material" class="sm:col-span-2" />
                <Select v-model="form.project_id" :options="projects.map((p) => ({ value: p.id, label: p.code }))" placeholder="Proyek" />
                <Select v-model="form.type" :options="['request', 'purchase', 'usage', 'return'].map((t) => ({ value: t, label: t }))" />
                <Input v-model.number="form.qty" type="number" step="0.01" placeholder="Qty" />
                <Button type="submit" size="sm">Simpan</Button>
            </form>
        </Card>

        <div class="mt-4 overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-3 py-2 text-left">Material</th><th class="px-3 py-2 text-left">Proyek</th><th class="px-3 py-2 text-right">Dibeli</th><th class="px-3 py-2 text-right">Terpakai</th><th class="px-3 py-2 text-right">Return</th><th class="px-3 py-2 text-right">Sisa</th></tr></thead>
                <tbody>
                    <tr v-for="(s, i) in stocks" :key="i" class="border-t border-slate-100">
                        <td class="px-3 py-2">{{ materials.find((m) => m.id === s.material_id)?.name }}</td>
                        <td class="px-3 py-2">{{ projects.find((p) => p.id === s.project_id)?.code }}</td>
                        <td class="px-3 py-2 text-right">{{ s.purchased }}</td>
                        <td class="px-3 py-2 text-right">{{ s.used }}</td>
                        <td class="px-3 py-2 text-right">{{ s.returned }}</td>
                        <td class="px-3 py-2 text-right font-medium">{{ Number(s.purchased) - Number(s.used) + Number(s.returned) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Card v-if="pendingRequests.length" class="mt-6" title="Request Material Menunggu Approval">
            <ul class="space-y-2 text-sm">
                <li v-for="r in pendingRequests" :key="r.id" class="flex items-center justify-between border-t border-slate-100 pt-2">
                    <span>{{ r.material?.name }} {{ r.qty }} {{ r.material?.unit }} — {{ r.project?.title }} ({{ r.requester?.name }})</span>
                    <Button v-if="canApprove" size="sm" @click="approve(r.id)">Setujui</Button>
                </li>
            </ul>
        </Card>
    </AppLayout>
</template>
