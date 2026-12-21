<script setup lang="ts">
import { Badge, Button, PageHeader, Pagination, Select } from '@/components/ui';import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';import { Head, Link, router } from '@inertiajs/vue3';import { ref, watch } from 'vue';
const props = defineProps<{ entries: { data: any[]; links: any[] }; filters: { status?: string }; canPost: boolean }>();
const status = ref(props.filters.status ?? '');
watch(status, () => router.get('/accounting/journals', { status: status.value }, { preserveState: true, replace: true }));
</script>

<template>
    <Head title="Jurnal Umum" />
    <AppLayout>
        <PageHeader title="Jurnal Umum" subtitle="Input manual & otomatis">
            <Link v-if="canPost" href="/accounting/journals/create"><Button size="sm">+ Jurnal Manual</Button></Link>
        </PageHeader>
        <div class="mb-4 max-w-xs"><Select v-model="status" :options="[{ value: 'draft', label: 'Draft' }, { value: 'posted', label: 'Posted' }]" placeholder="Semua Status" /></div>
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-3 py-2 text-left">No</th><th class="px-3 py-2 text-left">Tanggal</th><th class="px-3 py-2 text-left">Deskripsi</th><th class="px-3 py-2 text-left">Proyek</th><th class="px-3 py-2 text-center">Baris</th><th class="px-3 py-2 text-left">Periode</th><th class="px-3 py-2 text-center">Status</th></tr></thead>
                <tbody>
                    <tr v-for="e in entries.data" :key="e.id" class="border-t border-slate-100">
                        <td class="px-3 py-2"><Link :href="`/accounting/journals/${e.id}`" class="font-medium hover:underline">{{ e.number }}</Link></td>
                        <td class="px-3 py-2">{{ formatDate(e.date) }}</td><td class="px-3 py-2">{{ e.description }}</td><td class="px-3 py-2">{{ e.project?.code }}</td><td class="px-3 py-2 text-center">{{ e.lines_count }}</td><td class="px-3 py-2">{{ e.period?.name }} <span v-if="e.period?.status === 'closed'" class="text-xs text-red-600">(tutup)</span></td>
                        <td class="px-3 py-2 text-center"><Badge :tone="e.status === 'posted' ? 'green' : 'amber'">{{ e.status }}</Badge></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :links="entries.links" />
    </AppLayout>
</template>
