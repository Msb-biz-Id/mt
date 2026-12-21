<script setup lang="ts">
import { Badge, Card, PageHeader, StatCard } from '@/components/ui';import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatRupiah } from '@/lib/format';import { Head, Link } from '@inertiajs/vue3';
defineProps<{
    outlet: { id: number; code: string; name: string; legal_name?: string; brand?: string; address?: string; city?: string; province?: string; postal_code?: string; phone?: string; email?: string; manager_name?: string; pic_name?: string; outlet_type?: string; status: string; opened_at?: string; notes?: string; client?: { name: string } };
    projects: { id: number; code: string; title: string; procurement_type: string; status: string; start_date?: string; end_date?: string; rab_total?: string; hpp_total?: string; invoices_count: number; spks_count: number; basts_count: number }[];
    counts: { baru: number; renovasi: number; pengadaan: number };
    totalNilai: number;
    canManage: boolean;
}>();
</script>

<template>
    <Head :title="outlet.name" />
    <AppLayout>
        <PageHeader :title="outlet.name" :subtitle="`${outlet.code} · ${outlet.city}, ${outlet.province}`" back-href="/outlets">
            <Badge :tone="outlet.status === 'aktif' ? 'green' : 'amber'">{{ outlet.status }}</Badge>
            <a :href="`/outlets/${outlet.id}/export?download=1`" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium hover:bg-slate-50">Unduh PDF</a>
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard label="Baru" :value="`${counts.baru}×`" />
            <StatCard label="Renovasi" :value="`${counts.renovasi}×`" tone="amber" />
            <StatCard label="Pengadaan" :value="`${counts.pengadaan}×`" />
            <StatCard label="Total Nilai" :value="formatRupiah(totalNilai)" tone="green" />
        </div>

        <div class="mt-6 grid gap-4 lg:grid-cols-3">
            <Card title="Informasi Outlet" class="lg:col-span-2">
                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-xs text-slate-500">Nama Legal</dt><dd>{{ outlet.legal_name ?? '-' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Brand</dt><dd>{{ outlet.brand ?? '-' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-xs text-slate-500">Alamat</dt><dd>{{ outlet.address ?? '-' }}, {{ outlet.city }} {{ outlet.postal_code }} , {{ outlet.province }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Telepon</dt><dd>{{ outlet.phone ?? '-' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Email</dt><dd>{{ outlet.email ?? '-' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Manajer</dt><dd>{{ outlet.manager_name ?? '-' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">PIC</dt><dd>{{ outlet.pic_name ?? '-' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Tipe</dt><dd>{{ outlet.outlet_type }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Klien</dt><dd>{{ outlet.client?.name ?? '-' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Dibuka</dt><dd>{{ formatDate(outlet.opened_at) }}</dd></div>
                </dl>
            </Card>
            <Card title="Lokasi">
                <div class="flex h-48 items-center justify-center rounded-lg bg-slate-100 text-sm text-slate-500">Peta (lat/long) — {{ outlet.city }}</div>
            </Card>
        </div>

        <Card class="mt-6" title="Riwayat Proyek">
            <ul class="divide-y divide-slate-100">
                <li v-for="p in projects" :key="p.id" class="flex flex-wrap items-center justify-between gap-2 py-3 text-sm">
                    <div>
                        <Link :href="`/projects/${p.id}`" class="font-medium hover:underline">{{ p.title }}</Link>
                        <p class="text-xs text-slate-500">{{ p.code }} · {{ formatDate(p.start_date) }} – {{ formatDate(p.end_date) }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <Badge :tone="p.procurement_type === 'baru' ? 'blue' : p.procurement_type === 'renovasi' ? 'amber' : 'slate'">{{ p.procurement_type }}</Badge>
                        <span class="text-xs text-slate-500">{{ formatRupiah(Number(p.rab_total) > 0 ? p.rab_total : p.hpp_total) }}</span>
                    </div>
                </li>
                <li v-if="projects.length === 0" class="py-8 text-center text-sm text-slate-400">Belum ada proyek.</li>
            </ul>
        </Card>
    </AppLayout>
</template>
