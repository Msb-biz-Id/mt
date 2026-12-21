<script setup lang="ts">
import { Button, Card, Input, PageHeader, Select, Textarea } from '@/components/ui';import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
const props = defineProps<{
    project: any;
    templates: { id: number; name: string; is_default: boolean }[];
    vendors: { id: number; name: string }[];
    contracts: { id: number; title: string; total_value: string }[];
}>();

const form = useForm({
    template_id: props.templates.find((t) => t.is_default)?.id ?? '',
    vendor_id: '', contract_id: '', title: `SPK ${props.project.title}`,
    scope_of_work: '', start_date: '', end_date: '', notes: '',
});
const submit = () => form.post(`/projects/${props.project.id}/spk`);
</script>

<template>
    <Head title="Terbitkan SPK" />
    <AppLayout>
        <PageHeader :title="`Terbitkan SPK — ${project.title}`" subtitle="Data vendor, nilai kontrak, RAB & termin terisi otomatis dari template" :back-href="`/projects/${project.id}`" />
        <Card>
            <form class="grid gap-3 sm:grid-cols-2" @submit.prevent="submit">
                <Select v-model="form.template_id" :options="templates.map((t) => ({ value: t.id, label: t.name }))" placeholder="Pilih template" required />
                <Select v-model="form.vendor_id" :options="vendors.map((v) => ({ value: v.id, label: v.name }))" placeholder="Pilih vendor" required />
                <Select v-model="form.contract_id" :options="contracts.map((c) => ({ value: c.id, label: `${c.title} — Rp ${c.total_value}` }))" placeholder="Kontrak (opsional)" />
                <Input v-model="form.title" placeholder="Judul SPK" required />
                <Textarea v-model="form.scope_of_work" placeholder="Lingkup pekerjaan" class="sm:col-span-2" />
                <Input v-model="form.start_date" type="date" />
                <Input v-model="form.end_date" type="date" />
                <Textarea v-model="form.notes" placeholder="Catatan" class="sm:col-span-2" />
                <div class="sm:col-span-2 flex justify-end"><Button type="submit" :disabled="form.processing">Terbitkan SPK</Button></div>
            </form>
        </Card>
    </AppLayout>
</template>
