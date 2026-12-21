<script setup lang="ts">
import { Card, PageHeader, Select } from '@/components/ui';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import { Head, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps<{ logs: any[]; filters: { action?: string }; actions: string[] }>();
const action = ref(props.filters.action ?? '');
watch(action, () => router.get('/audit', { action: action.value }, { preserveState: true, replace: true }));
</script>

<template>
    <Head title="Audit Trail" />
    <AppLayout>
        <PageHeader title="Audit Trail" subtitle="Jejak aktivitas pengguna & perubahan data" />
        <div class="mb-4 max-w-xs"><Select v-model="action" :options="actions.map((a) => ({ value: a, label: a }))" placeholder="Semua Aksi" /></div>
        <Card>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-2 py-2 text-left">Waktu</th><th class="px-2 py-2 text-left">Pengguna</th><th class="px-2 py-2 text-left">Aksi</th><th class="px-2 py-2 text-left">Deskripsi</th><th class="px-2 py-2 text-left">IP</th></tr></thead>
                    <tbody>
                        <tr v-for="l in logs" :key="l.id" class="border-t border-slate-100">
                            <td class="px-2 py-1.5 whitespace-nowrap">{{ formatDate(l.created_at) }}</td>
                            <td class="px-2 py-1.5">{{ l.user?.name ?? '-' }}</td>
                            <td class="px-2 py-1.5 font-mono text-xs">{{ l.action }}</td>
                            <td class="px-2 py-1.5">{{ l.description }}</td>
                            <td class="px-2 py-1.5 text-xs text-slate-500">{{ l.ip_address }}</td>
                        </tr>
                        <tr v-if="logs.length === 0"><td colspan="5" class="px-2 py-10 text-center text-slate-400">Belum ada aktivitas tercatat.</td></tr>
                    </tbody>
                </table>
            </div>
        </Card>
    </AppLayout>
</template>
