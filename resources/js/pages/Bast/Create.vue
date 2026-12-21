<script setup lang="ts">
import { Button, Card, Input, PageHeader, Select, Textarea } from '@/components/ui';import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';import { computed } from 'vue';
const props = defineProps<{ project: any; templates: any[]; spks: any[] }>();
const form = useForm({
    template_id: props.templates.find((t) => t.is_default)?.id ?? '',
    vendor_id: '', spk_id: '', title: `BAST ${props.project.title}`,
    handover_date: new Date().toISOString().slice(0, 10), welfare_period_start: '', welfare_period_end: '', notes: '',
});
const vendors = computed(() => [...new Map(props.spks.filter((s) => s.vendor).map((s) => [s.vendor.id, s.vendor])).values()]);
const submit = () => form.post(`/projects/${props.project.id}/bast`);
</script>

<template>
    <Head title="Terbitkan BAST" />
    <AppLayout>
        <PageHeader :title="`Terbitkan BAST — ${project.title}`" subtitle="Data serah terima terisi dari proyek, vendor & RAB" :back-href="`/projects/${project.id}`" />
        <Card>
            <form class="grid gap-3 sm:grid-cols-2" @submit.prevent="submit">
                <Select v-model="form.template_id" :options="templates.map((t) => ({ value: t.id, label: t.name }))" placeholder="Pilih template" required />
                <Select v-model="form.vendor_id" :options="vendors.map((v: any) => ({ value: v.id, label: v.name }))" placeholder="Pilih vendor" required />
                <Select v-model="form.spk_id" :options="spks.map((s) => ({ value: s.id, label: `${s.number} — ${s.title}` }))" placeholder="SPK (opsional)" class="sm:col-span-2" />
                <Input v-model="form.title" placeholder="Judul BAST" required class="sm:col-span-2" />
                <Input v-model="form.handover_date" type="date" />
                <Input v-model="form.welfare_period_start" type="date" />
                <Input v-model="form.welfare_period_end" type="date" />
                <Textarea v-model="form.notes" placeholder="Catatan" class="sm:col-span-2" />
                <div class="sm:col-span-2 flex justify-end"><Button type="submit">Terbitkan BAST</Button></div>
            </form>
        </Card>
    </AppLayout>
</template>
