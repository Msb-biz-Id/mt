<script setup lang="ts">
import { Button, Card, Input, PageHeader, Select } from '@/components/ui';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

defineProps<{ categories: { id: number; name: string }[] }>();
const form = useForm({ code: '', name: '', unit: '', category_id: '' });
const submit = () => form.post('/materials', { onSuccess: () => form.reset() });
</script>

<template>
    <Head title="Material Baru" />
    <AppLayout>
        <PageHeader title="Material Baru" subtitle="Master material & satuan" back-href="/materials" />
        <Card>
            <form class="grid gap-3 sm:grid-cols-2" @submit.prevent="submit">
                <Input v-model="form.code" placeholder="Kode material" required />
                <Input v-model="form.name" placeholder="Nama material" required />
                <Input v-model="form.unit" placeholder="Satuan (m2, pcs, kg)" required />
                <Select v-model="form.category_id" :options="categories.map((c) => ({ value: c.id, label: c.name }))" placeholder="Kategori (opsional)" />
                <div class="sm:col-span-2 flex justify-end"><Button type="submit">Simpan Material</Button></div>
            </form>
        </Card>
    </AppLayout>
</template>
