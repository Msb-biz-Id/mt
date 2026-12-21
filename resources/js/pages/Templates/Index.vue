<script setup lang="ts">
import { Badge, Button, Card, Input, Modal, PageHeader, Select, Textarea } from '@/components/ui';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps<{ templates: any[]; canManage: boolean }>();
const open = ref(false);
const editing = ref<any>(null);

const form = useForm({ code: '', name: '', kind: 'spk', procurement_type: 'baru', body_html: '', paper: 'a4', orientation: 'portrait' });
const editForm = useForm({ name: '', body_html: '', paper: 'a4', orientation: 'portrait', is_active: true, is_default: false });

const openCreate = () => { editing.value = null; form.reset(); open.value = true; };
const openEdit = (t: any) => {
    editing.value = t;
    editForm.name = t.name; editForm.body_html = t.body_html; editForm.paper = t.paper; editForm.orientation = t.orientation;
    editForm.is_active = t.is_active; editForm.is_default = t.is_default;
    open.value = true;
};
const submitCreate = () => form.post('/templates', { onSuccess: () => { open.value = false; } });
const submitEdit = () => editForm.put(`/templates/${editing.value.id}`, { onSuccess: () => { open.value = false; } });
const placeholders = '{{spk_number}} {{bast_number}} {{project_title}} {{outlet_name}} {{vendor_name}} {{contract_value}} {{rab_summary_table}} {{term_summary_table}} {{handover_date}} {{welfare_period_start}} {{welfare_period_end}}';
</script>

<template>
    <Head title="Template SPK & BAST" />
    <AppLayout>
        <PageHeader title="Template SPK & BAST" subtitle="Template dinamis — data vendor, anggaran, termin terisi otomatis">
            <Button v-if="canManage" size="sm" @click="openCreate">+ Template</Button>
        </PageHeader>
        <div class="grid gap-4 md:grid-cols-2">
            <Card v-for="t in templates" :key="t.id" :title="t.name" :subtitle="`${t.code} · ${t.kind.toUpperCase()} · v${t.version}`">
                <div class="mb-3 flex flex-wrap gap-1.5">
                    <Badge :tone="t.kind === 'spk' ? 'blue' : 'amber'">{{ t.kind }}</Badge>
                    <Badge v-if="t.is_default" tone="green">default</Badge>
                    <Badge v-if="!t.is_active" tone="red">nonaktif</Badge>
                    <Badge>{{ t.paper }} {{ t.orientation }}</Badge>
                </div>
                <p class="mb-3 line-clamp-3 text-xs text-slate-500">{{ t.body_html.slice(0, 220) }}...</p>
                <Button v-if="canManage" variant="outline" size="sm" @click="openEdit(t)">Edit Template</Button>
            </Card>
        </div>

        <Modal :open="open" :title="editing ? 'Edit Template' : 'Template Baru'" @close="open = false">
            <form v-if="editing" class="grid gap-3" @submit.prevent="submitEdit">
                <Input v-model="editForm.name" placeholder="Nama template" required />
                <Textarea v-model="editForm.body_html" :rows="12" required />
                <div class="grid gap-2 sm:grid-cols-2">
                    <Select v-model="editForm.paper" :options="['a4', 'legal', 'a5'].map((p) => ({ value: p, label: p }))" />
                    <Select v-model="editForm.orientation" :options="[{ value: 'portrait', label: 'Portrait' }, { value: 'landscape', label: 'Landscape' }]" />
                </div>
                <p class="rounded-lg bg-slate-50 p-2 font-mono text-[11px] text-slate-500">{{ placeholders }}</p>
                <Button type="submit">Simpan Perubahan</Button>
            </form>
            <form v-else class="grid gap-3" @submit.prevent="submitCreate">
                <Input v-model="form.code" placeholder="Kode template" required />
                <Input v-model="form.name" placeholder="Nama template" required />
                <Select v-model="form.kind" :options="[{ value: 'spk', label: 'SPK' }, { value: 'bast', label: 'BAST' }]" />
                <Textarea v-model="form.body_html" :rows="12" required />
                <div class="grid gap-2 sm:grid-cols-2">
                    <Select v-model="form.paper" :options="['a4', 'legal', 'a5'].map((p) => ({ value: p, label: p }))" />
                    <Select v-model="form.orientation" :options="[{ value: 'portrait', label: 'Portrait' }, { value: 'landscape', label: 'Landscape' }]" />
                </div>
                <p class="rounded-lg bg-slate-50 p-2 font-mono text-[11px] text-slate-500">{{ placeholders }}</p>
                <Button type="submit">Simpan Template</Button>
            </form>
        </Modal>
    </AppLayout>
</template>
