<script setup lang="ts">
import { Button, Card, PageHeader, Select, Textarea } from '@/components/ui';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

defineProps<{ outlets: any[] }>();
const form = useForm({ project_id: '', csv: 'kategori;item;volume;satuan;harga_satuan\nPEKERJAAN PERSIAPAN;Pembersihan lokasi;1;ls;1500000\nBANGUNAN OUTLET;Pasang dinding;50;m2;250000' });
const submit = () => form.post('/imports');
</script>

<template>
    <Head title="Import RAB/HPP" />
    <AppLayout>
        <PageHeader title="Import RAB / HPP" subtitle="Tempel CSV — kategori;item;volume;satuan;harga_satuan" />
        <Card>
            <form class="grid gap-3" @submit.prevent="submit">
                <Select v-model="form.project_id" :options="outlets.map((o) => ({ value: o.id, label: `${o.code} — ${o.name}` }))" placeholder="Pilih proyek" required />
                <p v-if="form.errors.project_id" class="text-xs text-red-600">{{ form.errors.project_id }}</p>
                <Textarea v-model="form.csv" :rows="12" required class="font-mono text-xs" />
                <div class="flex justify-end"><Button type="submit" :disabled="form.processing">Import RAB</Button></div>
            </form>
        </Card>
    </AppLayout>
</template>
