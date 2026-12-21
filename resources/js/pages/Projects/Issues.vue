<script setup lang="ts">
import { Button, Card, Input, PageHeader, Select } from '@/components/ui';import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
const props = defineProps<{ project: any; issues: any[]; canManage: boolean }>();
const form = useForm({ aspect: '', issue: '', action: '', pic: '', status: 'open', due_date: '' });
const submit = () => form.post(`/projects/${props.project.id}/issues`, { preserveScroll: true, onSuccess: () => form.reset() });
</script>

<template>
    <Head :title="`Evaluasi — ${project.title}`" />
    <AppLayout>
        <PageHeader :title="`Evaluasi & Kendala — ${project.title}`" :back-href="`/projects/${project.id}`" />
        <Card title="Daftar Kendala">
            <ul class="space-y-2 text-sm">
                <li v-for="i in issues" :key="i.id" class="border-t border-slate-100 pt-2">
                    <p class="font-medium">{{ i.aspect }} <span class="text-xs text-slate-500">({{ i.status }})</span></p>
                    <p class="text-slate-600">{{ i.issue }}</p>
                </li>
            </ul>
        </Card>
        <Card v-if="canManage" class="mt-4" title="Catat Kendala">
            <form class="grid gap-2 sm:grid-cols-2" @submit.prevent="submit">
                <Input v-model="form.aspect" placeholder="Aspek" required />
                <Select v-model="form.status" :options="[{ value: 'open', label: 'Open' }, { value: 'in_progress', label: 'Proses' }, { value: 'resolved', label: 'Selesai' }]" />
                <Input v-model="form.issue" placeholder="Kendala" class="sm:col-span-2" required />
                <Input v-model="form.action" placeholder="Tindakan" class="sm:col-span-2" />
                <Input v-model="form.pic" placeholder="PIC" />
                <Input v-model="form.due_date" type="date" />
                <div class="sm:col-span-2 flex justify-end"><Button type="submit" size="sm">Simpan</Button></div>
            </form>
        </Card>
    </AppLayout>
</template>
