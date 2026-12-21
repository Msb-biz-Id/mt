<script setup lang="ts">
import { Badge, PageHeader, Pagination, Select } from '@/components/ui';import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatRupiah } from '@/lib/format';import { Head, Link, router } from '@inertiajs/vue3';import { ref, watch } from 'vue';
const props = defineProps<{
    invoices: { data: any[]; links: any[] };
    filters: { status?: string };
    canManage: boolean;
    canApprove: boolean;
}>();
const status = ref(props.filters.status ?? '');
watch(status, () => router.get('/invoices', { status: status.value }, { preserveState: true, replace: true }));
const tone = (s: string) => ({ draft: 'slate', sent: 'blue', approved: 'blue', partial: 'amber', paid: 'green', overdue: 'red' } as Record<string, string>)[s] ?? 'slate';
</script>

<template>
    <Head title="Invoice" />
    <AppLayout>
        <PageHeader title="Invoice" subtitle="Tagihan klien atas termin / pengadaan" />
        <div class="mb-4 max-w-xs"><Select v-model="status" :options="[{ value: 'draft', label: 'Draft' }, { value: 'sent', label: 'Terkirim' }, { value: 'partial', label: 'Sebagian' }, { value: 'paid', label: 'Lunas' }]" placeholder="Semua Status" /></div>
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-3 py-2 text-left">No</th><th class="px-3 py-2 text-left">Proyek</th><th class="px-3 py-2 text-left">Klien</th><th class="px-3 py-2 text-left">Terbit</th><th class="px-3 py-2 text-left">Jatuh Tempo</th><th class="px-3 py-2 text-right">Subtotal</th><th class="px-3 py-2 text-right">Sisa</th><th class="px-3 py-2 text-center">Status</th></tr></thead>
                <tbody>
                    <tr v-for="i in invoices.data" :key="i.id" class="border-t border-slate-100">
                        <td class="px-3 py-2"><Link :href="`/invoices/${i.id}`" class="font-medium hover:underline">{{ i.number }}</Link></td>
                        <td class="px-3 py-2">{{ i.project?.title }}</td>
                        <td class="px-3 py-2">{{ i.client?.name }}</td>
                        <td class="px-3 py-2">{{ formatDate(i.issue_date) }}</td>
                        <td class="px-3 py-2">{{ formatDate(i.due_date) }}</td>
                        <td class="px-3 py-2 text-right">{{ formatRupiah(i.subtotal) }}</td>
                        <td class="px-3 py-2 text-right">{{ formatRupiah(i.remaining) }}</td>
                        <td class="px-3 py-2 text-center"><Badge :tone="tone(i.status) as any">{{ i.status }}</Badge></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <Pagination :links="invoices.links" />
    </AppLayout>
</template>
