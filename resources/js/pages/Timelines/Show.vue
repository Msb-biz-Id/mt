<script setup lang="ts">
import { Button, Card, Input, PageHeader } from '@/components/ui';import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';import { Head, useForm } from '@inertiajs/vue3';import { onMounted, ref, watch } from 'vue';
const props = defineProps<{ project: any; timeline: any; canManage: boolean }>();
const ganttEl = ref<HTMLElement | null>(null);

const form = useForm({
    name: 'Jadwal Proyek',
    start_date: props.project.start_date?.slice(0, 10) ?? '',
    end_date: props.project.end_date?.slice(0, 10) ?? '',
    items: [{ name: 'Pekerjaan Persiapan', start_date: props.project.start_date?.slice(0, 10) ?? '', end_date: props.project.end_date?.slice(0, 10) ?? '', weight_percent: 10 }],
});

const addItem = () => form.items.push({ name: '', start_date: props.project.start_date?.slice(0, 10) ?? '', end_date: props.project.end_date?.slice(0, 10) ?? '', weight_percent: 0 });
const submit = () => form.post(`/projects/${props.project.id}/timeline`, { preserveScroll: true });

async function renderGantt() {
    if (!ganttEl.value || !props.timeline?.items?.length) return;
    const mod = await import('frappe-gantt');
    const Gantt = mod.default;
    ganttEl.value.innerHTML = '';
    new Gantt(ganttEl.value, props.timeline.items.map((i: any) => ({
        id: String(i.id), name: i.name, start: i.start_date.slice(0, 10), end: i.end_date.slice(0, 10), progress: Number(i.progress_percent), dependencies: i.depends_on_item_id ? String(i.depends_on_item_id) : '',
    })), { view_mode: 'Week', language: 'id', readonly: true, bar_height: 22 });
}
onMounted(renderGantt);
watch(() => props.timeline, renderGantt);
</script>

<template>
    <Head :title="`Timeline — ${project.title}`" />
    <AppLayout>
        <PageHeader :title="`Timeline — ${project.title}`" :subtitle="`${project.code} · ${project.outlet?.name}`" :back-href="`/projects/${project.id}`" />
        <Card title="Gantt Chart">
            <div ref="ganttEl" class="min-h-[240px] overflow-x-auto" />
            <p v-if="!timeline" class="text-sm text-slate-400">Belum ada timeline.</p>
        </Card>
        <Card v-if="timeline" class="mt-4" title="Item Timeline">
            <ul class="space-y-1 text-sm">
                <li v-for="i in timeline.items" :key="i.id" class="flex justify-between border-t border-slate-100 py-1.5">
                    <span>{{ i.name }}</span><span class="text-xs text-slate-500">{{ formatDate(i.start_date) }} – {{ formatDate(i.end_date) }} · {{ i.progress_percent }}%</span>
                </li>
            </ul>
        </Card>
        <Card v-if="canManage" class="mt-4" title="Buat Timeline Baru">
            <form class="grid gap-2" @submit.prevent="submit">
                <Input v-model="form.name" placeholder="Nama timeline" required />
                <div class="grid gap-2 sm:grid-cols-2"><Input v-model="form.start_date" type="date" required /><Input v-model="form.end_date" type="date" required /></div>
                <div v-for="(it, idx) in form.items" :key="idx" class="grid gap-2 sm:grid-cols-4">
                    <Input v-model="it.name" placeholder="Nama item" required />
                    <Input v-model="it.start_date" type="date" required />
                    <Input v-model="it.end_date" type="date" required />
                    <Input v-model.number="it.weight_percent" type="number" placeholder="Bobot %" />
                </div>
                <div class="flex justify-between"><Button type="button" variant="outline" size="sm" @click="addItem">+ Item</Button><Button type="submit" size="sm">Simpan Timeline</Button></div>
            </form>
        </Card>
    </AppLayout>
</template>
