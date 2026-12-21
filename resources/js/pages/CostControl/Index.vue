<script setup lang="ts">
import { Card, PageHeader, StatCard } from '@/components/ui';import AppLayout from '@/layouts/AppLayout.vue';
import { formatRupiah } from '@/lib/format';import { Head, Link } from '@inertiajs/vue3';
defineProps<{
    summary: { projects: { id: number; code: string; title: string; procurement_type: string; nilai_kontrak: number; budget: number; biaya: number; proyeksi_laba: number }[]; total_nilai_kontrak: number; total_proyeksi_laba: number };
    projects: { id: number; code: string; title: string }[];
}>();
</script>

<template>
    <Head title="Cost Control" />
    <AppLayout>
        <PageHeader title="Cost Control" subtitle="Pengendalian biaya seluruh proyek" />
        <div class="grid gap-4 sm:grid-cols-2">
            <StatCard label="Total Nilai Kontrak" :value="formatRupiah(summary.total_nilai_kontrak)" />
            <StatCard label="Total Proyeksi Laba" :value="formatRupiah(summary.total_proyeksi_laba)" tone="green" />
        </div>
        <Card class="mt-6" title="Ringkasan per Proyek">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-2 py-2 text-left">Proyek</th><th class="px-2 py-2 text-right">Nilai Kontrak</th><th class="px-2 py-2 text-right">Anggaran</th><th class="px-2 py-2 text-right">Biaya Aktual</th><th class="px-2 py-2 text-right">Proyeksi Laba</th><th /></tr></thead>
                    <tbody>
                        <tr v-for="p in summary.projects" :key="p.id" class="border-t border-slate-100">
                            <td class="px-2 py-1.5"><Link :href="`/projects/${p.id}/cost-control`" class="font-medium hover:underline">{{ p.title }}</Link><p class="text-xs text-slate-500">{{ p.code }}</p></td>
                            <td class="px-2 py-1.5 text-right">{{ formatRupiah(p.nilai_kontrak) }}</td>
                            <td class="px-2 py-1.5 text-right">{{ formatRupiah(p.budget) }}</td>
                            <td class="px-2 py-1.5 text-right">{{ formatRupiah(p.biaya) }}</td>
                            <td class="px-2 py-1.5 text-right" :class="p.proyeksi_laba >= 0 ? 'text-emerald-600' : 'text-red-600'">{{ formatRupiah(p.proyeksi_laba) }}</td>
                            <td class="px-2 py-1.5 text-right"><Link :href="`/projects/${p.id}/cost-control`" class="text-xs underline">Detail</Link></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Card>
    </AppLayout>
</template>
