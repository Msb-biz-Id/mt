<script setup lang="ts">
import { Badge, Button, Card, Input, PageHeader, Select, StatCard } from '@/components/ui';import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatRupiah } from '@/lib/format';import { Head, Link, useForm } from '@inertiajs/vue3';import { computed, ref } from 'vue';import { Bar } from 'vue-chartjs';import { Chart as ChartJS, BarElement, CategoryScale, Legend, LinearScale, Title, Tooltip } from 'chart.js';
ChartJS.register(CategoryScale, LinearScale, BarElement, Title, Tooltip, Legend);

const props = defineProps<{
    project: Record<string, any>;
    progress: number | null;
    progressHistory?: any[];
    can: Record<string, boolean>;
}>();

const p = computed(() => props.project);
const approvedRab = computed(() => (p.value.rab_versions ?? []).find((v: any) => v.is_approved) ?? (p.value.rab_versions ?? [])[0] ?? null);
const isBaru = computed(() => p.value.procurement_type === 'baru');
const isRenovasi = computed(() => p.value.procurement_type === 'renovasi');
const isPengadaan = computed(() => p.value.procurement_type === 'pengadaan');

const progressForm = useForm({ rab_item_id: '', percent: 0, note: '' });
const submitProgress = () => progressForm.post(`/projects/${p.value.id}/progress`, { preserveScroll: true, onSuccess: () => progressForm.reset('note', 'percent') });

const invoiceForm = useForm({ invoice_type: 'termin', percent: 30, issue_date: new Date().toISOString().slice(0, 10), due_date: new Date().toISOString().slice(0, 10), notes: '' });
const submitInvoice = () => invoiceForm.post(`/projects/${p.value.id}/invoices`, { preserveScroll: true });

const issueForm = useForm({ aspect: '', issue: '', action: '', pic: '', status: 'open', due_date: '' });
const submitIssue = () => issueForm.post(`/projects/${p.value.id}/issues`, { preserveScroll: true, onSuccess: () => issueForm.reset() });

const activeTab = ref('ringkasan');
const costChart = computed(() => {
    const list = (approvedRab.value?.categories ?? []).map((c: any) => ({
        name: c.name,
        budget: c.items.reduce((s: number, i: any) => s + Number(i.total_price), 0),
        progress: c.items.reduce((s: number, i: any) => s + Number(i.total_price) * Number(i.latest_progress?.percent ?? 0) / 100, 0),
    }));
    return { labels: list.map((x: any) => x.name.slice(0, 12)), datasets: [{ label: 'Anggaran', data: list.map((x: any) => x.budget), backgroundColor: '#1e293b' }, { label: 'Realisasi Progress', data: list.map((x: any) => x.progress), backgroundColor: '#10b981' }] };
});
</script>

<template>
    <Head :title="p.title" />
    <AppLayout>
        <PageHeader :title="p.title" :subtitle="`${p.code} · ${p.outlet?.name} · ${p.client?.name ?? '-'}`" back-href="/projects">
            <Badge :tone="isBaru ? 'blue' : isRenovasi ? 'amber' : 'slate'">{{ p.procurement_type }}</Badge>
            <Badge :tone="p.status === 'aktif' ? 'green' : 'slate'">{{ p.status }}</Badge>
            <a :href="`/projects/${p.id}/export?download=1`" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium hover:bg-slate-50">Unduh PDF RAB</a>
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard label="Nilai Kontrak / RAB" :value="formatRupiah(Number(p.rab_total) > 0 ? p.rab_total : p.hpp_total)" />
            <StatCard v-if="progress !== null" label="Progres" :value="`${progress}%`" tone="green" />
            <StatCard v-if="isPengadaan" label="HPP" :value="formatRupiah(p.hpp_total)" />
            <StatCard label="Invoice" :value="String((p.invoices ?? []).length)" />
            <StatCard label="SPK / BAST" :value="`${(p.spks ?? []).length} / ${(p.basts ?? []).length}`" />
        </div>

        <div class="mt-6 flex gap-1 overflow-x-auto border-b border-slate-200">
            <button v-for="t in ['ringkasan', 'rab', ...(isPengadaan ? [] : ['progres', 'timeline', 'checklist', 'evaluasi']), ...(isBaru ? ['spk', 'bast'] : []), 'invoice', ...(can.finance_view ? ['keuangan'] : [])]" :key="t" class="whitespace-nowrap px-4 py-2 text-sm font-medium capitalize" :class="activeTab === t ? 'border-b-2 border-slate-900 text-slate-900' : 'text-slate-500 hover:text-slate-800'" @click="activeTab = t">{{ t }}</button>
        </div>

        <div class="mt-4 space-y-4">
            <template v-if="activeTab === 'ringkasan'">
                <Card title="Informasi Proyek">
                    <dl class="grid gap-3 text-sm sm:grid-cols-2">
                        <div><dt class="text-xs text-slate-500">Outlet</dt><dd><Link :href="`/outlets/${p.outlet?.id}`" class="hover:underline">{{ p.outlet?.name }}</Link></dd></div>
                        <div><dt class="text-xs text-slate-500">Klien</dt><dd>{{ p.client?.name ?? '-' }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Lokasi</dt><dd>{{ p.city }}, {{ p.province }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Area / Cakupan</dt><dd>{{ p.scope_area ?? '-' }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Mulai</dt><dd>{{ formatDate(p.start_date) }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Selesai</dt><dd>{{ formatDate(p.end_date) }}</dd></div>
                        <div><dt class="text-xs text-slate-500">Fee %</dt><dd>{{ p.fee_percent }}%</dd></div>
                        <div><dt class="text-xs text-slate-500">Margin %</dt><dd>{{ p.margin_percent }}%</dd></div>
                    </dl>
                </Card>
                <Card v-if="approvedRab && !isPengadaan" title="Grafik Anggaran vs Progres per Kategori">
                    <div class="h-72"><Bar :data="costChart" :options="{ responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }" /></div>
                </Card>
            </template>

            <template v-if="activeTab === 'rab'">
                <div v-if="can.rab_manage || can.rab_approve" class="flex justify-end gap-2">
                    <Link :href="`/projects/${p.id}/rab/create`"><Button size="sm">+ RAB / HPP</Button></Link>
                </div>
                <template v-if="!isPengadaan">
                    <Card v-for="v in p.rab_versions ?? []" :key="v.id" :title="`RAB Versi ${v.version}`" :subtitle="`Total ${formatRupiah(v.total_value)} · ${v.is_approved ? 'Approved' : 'Draft'}`">
                        <div class="space-y-3">
                            <div v-for="c in v.categories" :key="c.id">
                                <p class="mb-1 text-sm font-semibold">{{ c.code }}. {{ c.name }}</p>
                                <table class="w-full text-sm">
                                    <tbody>
                                        <tr v-for="i in c.items" :key="i.id" class="border-t border-slate-100">
                                            <td class="py-1.5">{{ i.name }}</td>
                                            <td class="py-1.5 text-right">{{ Number(i.volume) }} {{ i.unit }}</td>
                                            <td class="py-1.5 text-right">{{ formatRupiah(i.unit_price) }}</td>
                                            <td class="py-1.5 text-right font-medium">{{ formatRupiah(i.total_price) }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div v-if="can.rab_approve && !v.is_approved" class="mt-3">
                            <Button size="sm" @click="$inertia.post(`/rab-versions/${v.id}/approve`)">Approve RAB</Button>
                        </div>
                    </Card>
                </template>
                <template v-else>
                    <Card title="HPP (Harga Pokok Pengadaan)">
                        <table class="w-full text-sm">
                            <tbody>
                                <tr v-for="i in p.hpp_items ?? []" :key="i.id" class="border-t border-slate-100">
                                    <td class="py-1.5">{{ i.name }}</td>
                                    <td class="py-1.5 text-right">{{ Number(i.qty) }} {{ i.unit }}</td>
                                    <td class="py-1.5 text-right">{{ formatRupiah(i.unit_cost) }}</td>
                                    <td class="py-1.5 text-right font-medium">{{ formatRupiah(i.total_cost) }}</td>
                                    <td class="py-1.5 pl-2 text-xs text-slate-500">{{ i.vendor?.name }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </Card>
                </template>
            </template>

            <template v-if="activeTab === 'progres'">
                <Card v-if="can.progress_manage && approvedRab" title="Input Progres Item">
                    <form class="grid gap-3 sm:grid-cols-4" @submit.prevent="submitProgress">
                        <Select v-model="progressForm.rab_item_id" :options="approvedRab.categories.flatMap((c: any) => c.items.map((i: any) => ({ value: i.id, label: `${c.code}. ${i.name}` })))" placeholder="Pilih item" class="sm:col-span-2" />
                        <Input v-model.number="progressForm.percent" type="number" step="0.01" placeholder="Progress 0-100" />
                        <Input v-model="progressForm.note" placeholder="Catatan" />
                        <div class="sm:col-span-4 flex justify-end"><Button type="submit" size="sm">Simpan Progres</Button></div>
                    </form>
                </Card>
                <Card title="Riwayat Progress Terbaru"><ul class="space-y-1 text-sm"><li v-for="h in progressHistory ?? []" :key="h.id" class="flex justify-between border-t border-slate-100 pt-1.5"><span>{{ h.item?.name }} — {{ h.percent }}% <span class="text-xs text-slate-400">{{ h.note }}</span></span><span class="text-xs text-slate-500">{{ h.reporter?.name }}</span></li><li v-if="(progressHistory ?? []).length === 0" class="text-slate-400">Belum ada progress.</li></ul></Card>
                <Card v-for="c in approvedRab?.categories ?? []" :key="c.id" :title="`${c.code}. ${c.name}`">
                    <table class="w-full text-sm">
                        <tbody>
                            <tr v-for="i in c.items" :key="i.id" class="border-t border-slate-100">
                                <td class="py-1.5">{{ i.name }}</td>
                                <td class="py-1.5 text-right">{{ formatRupiah(i.total_price) }}</td>
                                <td class="w-48 py-1.5 pl-4">
                                    <div class="h-2 overflow-hidden rounded-full bg-slate-100">
                                        <div class="h-full rounded-full bg-emerald-500" :style="{ width: `${Math.min(100, Number(i.latest_progress?.percent ?? 0))}%` }" />
                                    </div>
                                    <span class="text-xs text-slate-500">{{ i.latest_progress?.percent ?? 0 }}%</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </Card>
            </template>

            <template v-if="activeTab === 'timeline'">
                <Card title="Timeline">
                    <Link :href="`/projects/${p.id}/timeline`"><Button size="sm">Buka Timeline / Gantt</Button></Link>
                    <ul class="mt-3 space-y-1 text-sm">
                        <li v-for="i in (p.timelines?.[0]?.items ?? [])" :key="i.id" class="flex justify-between border-t border-slate-100 py-1.5">
                            <span>{{ i.name }}</span>
                            <span class="text-xs text-slate-500">{{ formatDate(i.start_date) }} – {{ formatDate(i.end_date) }} · {{ i.progress_percent }}%</span>
                        </li>
                    </ul>
                </Card>
            </template>

            <template v-if="activeTab === 'checklist'">
                <Card v-for="c in p.checklists ?? []" :key="c.id" :title="c.title" :subtitle="`Diperiksa ${formatDate(c.inspection_date)} oleh ${c.inspector_name}`">
                    <ul class="space-y-1 text-sm">
                        <li v-for="i in c.items" :key="i.id" class="flex justify-between border-t border-slate-100 py-1.5">
                            <span>{{ i.section }} — {{ i.name }}</span>
                            <Badge :tone="i.result === 'sesuai' ? 'green' : i.result === 'perbaikan' ? 'red' : 'slate'">{{ i.result ?? '-' }}</Badge>
                        </li>
                    </ul>
                </Card>
                <p v-if="(p.checklists ?? []).length === 0" class="text-sm text-slate-400">Belum ada checklist.</p>
            </template>

            <template v-if="activeTab === 'evaluasi'">
                <Card title="Kendala / Evaluasi">
                    <ul class="mb-4 space-y-2 text-sm">
                        <li v-for="i in p.issues ?? []" :key="i.id" class="flex justify-between border-t border-slate-100 pt-2">
                            <div><p class="font-medium">{{ i.aspect }}</p><p class="text-slate-600">{{ i.issue }}</p></div>
                            <Badge :tone="i.status === 'resolved' ? 'green' : 'amber'">{{ i.status }}</Badge>
                        </li>
                    </ul>
                    <form v-if="can.progress_manage" class="grid gap-2 sm:grid-cols-4" @submit.prevent="submitIssue">
                        <Input v-model="issueForm.aspect" placeholder="Aspek" required />
                        <Input v-model="issueForm.issue" placeholder="Kendala" required class="sm:col-span-2" />
                        <Select v-model="issueForm.status" :options="[{ value: 'open', label: 'Open' }, { value: 'in_progress', label: 'Proses' }, { value: 'resolved', label: 'Selesai' }]" />
                        <div class="sm:col-span-4 flex justify-end"><Button type="submit" size="sm">Catat Kendala</Button></div>
                    </form>
                </Card>
            </template>

            <template v-if="activeTab === 'spk'">
                <Card title="SPK">
                    <div v-if="can.spk_issue" class="mb-3"><Link :href="`/projects/${p.id}/spk/create`"><Button size="sm">+ Terbitkan SPK</Button></Link></div>
                    <ul class="space-y-2 text-sm">
                        <li v-for="s in p.spks ?? []" :key="s.id" class="flex justify-between border-t border-slate-100 pt-2">
                            <Link :href="`/spks/${s.id}`" class="font-medium hover:underline">{{ s.number }} — {{ s.title }}</Link>
                            <span>{{ s.vendor?.name }} · {{ formatRupiah(s.total_value) }}</span>
                        </li>
                    </ul>
                </Card>
            </template>

            <template v-if="activeTab === 'bast'">
                <Card title="BAST">
                    <div v-if="can.spk_issue" class="mb-3"><Link :href="`/projects/${p.id}/bast/create`"><Button size="sm">+ Terbitkan BAST</Button></Link></div>
                    <ul class="space-y-2 text-sm">
                        <li v-for="b in p.basts ?? []" :key="b.id" class="flex justify-between border-t border-slate-100 pt-2">
                            <Link :href="`/basts/${b.id}`" class="font-medium hover:underline">{{ b.number }} — {{ b.title }}</Link>
                            <span>{{ b.vendor?.name }}</span>
                        </li>
                    </ul>
                </Card>
            </template>

            <template v-if="activeTab === 'invoice'">
                <Card title="Invoice">
                    <form v-if="can.invoice_manage" class="mb-4 grid gap-2 sm:grid-cols-5" @submit.prevent="submitInvoice">
                        <Select v-model="invoiceForm.invoice_type" :options="[{ value: 'dp', label: 'DP' }, { value: 'termin', label: 'Termin' }, { value: 'pelunasan', label: 'Pelunasan' }, { value: 'pengadaan', label: 'Pengadaan' }]" />
                        <Input v-model.number="invoiceForm.percent" type="number" step="0.01" placeholder="%" />
                        <Input v-model="invoiceForm.issue_date" type="date" />
                        <Input v-model="invoiceForm.due_date" type="date" />
                        <Button type="submit" size="sm">Buat Invoice</Button>
                    </form>
                    <ul class="space-y-2 text-sm">
                        <li v-for="i in p.invoices ?? []" :key="i.id" class="flex justify-between border-t border-slate-100 pt-2">
                            <Link :href="`/invoices/${i.id}`" class="font-medium hover:underline">{{ i.number }}</Link>
                            <span>{{ formatRupiah(i.subtotal) }} · {{ i.status }}</span>
                        </li>
                    </ul>
                </Card>
            </template>

            <template v-if="activeTab === 'keuangan'">
                <Card title="Keuangan Proyek">
                    <div class="grid gap-3 sm:grid-cols-2">
                        <Link :href="`/projects/${p.id}/cost-control`"><Button variant="outline" class="w-full">Buka Cost Control</Button></Link>
                        <Link :href="`/finance?project_id=${p.id}`"><Button variant="outline" class="w-full">Buku Kas Proyek</Button></Link>
                        <Link :href="`/projects/${p.id}/closing`"><Button variant="outline" class="w-full">Penutupan Proyek</Button></Link>
                    </div>
                </Card>
            </template>
        </div>
    </AppLayout>
</template>
