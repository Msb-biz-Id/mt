<script setup lang="ts">
import { Button, Card, Input, PageHeader } from '@/components/ui';import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';import { computed } from 'vue';
const props = defineProps<{ project: any; categories: any[] }>();
const isPengadaan = computed(() => props.project.procurement_type === 'pengadaan');

const rabForm = useForm({
    categories: [{ code: 'A', name: 'PEKERJAAN PERSIAPAN', items: [{ name: '', spec: '', volume: 1, unit: 'paket', unit_price: 0, vendor_id: '' }] }],
});
const hppForm = useForm({ items: [{ name: '', qty: 1, unit: 'unit', unit_cost: 0, vendor_id: '' }] });

const addCategory = () => rabForm.categories.push({ code: String.fromCharCode(65 + rabForm.categories.length), name: '', items: [{ name: '', spec: '', volume: 1, unit: 'paket', unit_price: 0, vendor_id: '' }] });
const addItem = (ci: number) => rabForm.categories[ci].items.push({ name: '', spec: '', volume: 1, unit: 'paket', unit_price: 0, vendor_id: '' });
const addHpp = () => hppForm.items.push({ name: '', qty: 1, unit: 'unit', unit_cost: 0, vendor_id: '' });
const submitRab = () => rabForm.post(`/projects/${props.project.id}/rab`);
const submitHpp = () => hppForm.post(`/projects/${props.project.id}/hpp`);
</script>

<template>
    <Head title="RAB / HPP" />
    <AppLayout>
        <PageHeader :title="`${isPengadaan ? 'HPP' : 'RAB Baru'} — ${project.title}`" :back-href="`/projects/${project.id}`" />
        <Card v-if="!isPengadaan">
            <form class="space-y-4" @submit.prevent="submitRab">
                <div v-for="(c, ci) in rabForm.categories" :key="ci" class="rounded-lg border border-slate-200 p-3">
                    <div class="mb-2 grid gap-2 sm:grid-cols-4">
                        <Input v-model="c.code" placeholder="Kode" required />
                        <Input v-model="c.name" placeholder="Nama kategori" required class="sm:col-span-3" />
                    </div>
                    <div v-for="(it, ii) in c.items" :key="ii" class="mb-2 grid gap-2 sm:grid-cols-8">
                        <Input v-model="it.name" placeholder="Uraian" required class="sm:col-span-3" />
                        <Input v-model="it.spec" placeholder="Spek" />
                        <Input v-model.number="it.volume" type="number" step="0.01" placeholder="Volume" />
                        <Input v-model="it.unit" placeholder="Satuan" />
                        <Input v-model.number="it.unit_price" type="number" placeholder="Harga satuan" />
                        <span class="self-center text-xs text-slate-500">{{ (Number(it.volume) * Number(it.unit_price)).toLocaleString('id-ID') }}</span>
                    </div>
                    <Button type="button" variant="outline" size="sm" @click="addItem(ci)">+ Item</Button>
                </div>
                <div class="flex justify-between"><Button type="button" variant="outline" size="sm" @click="addCategory">+ Kategori</Button><Button type="submit" :disabled="rabForm.processing">Simpan RAB</Button></div>
            </form>
        </Card>
        <Card v-else>
            <form class="space-y-3" @submit.prevent="submitHpp">
                <div v-for="(it, i) in hppForm.items" :key="i" class="grid gap-2 sm:grid-cols-5">
                    <Input v-model="it.name" placeholder="Nama barang/jasa" required class="sm:col-span-2" />
                    <Input v-model.number="it.qty" type="number" step="0.01" placeholder="Qty" />
                    <Input v-model="it.unit" placeholder="Satuan" />
                    <Input v-model.number="it.unit_cost" type="number" placeholder="Harga beli" />
                </div>
                <div class="flex justify-between"><Button type="button" variant="outline" size="sm" @click="addHpp">+ Item</Button><Button type="submit">Simpan HPP</Button></div>
            </form>
        </Card>
    </AppLayout>
</template>
