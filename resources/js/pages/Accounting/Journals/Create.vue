<script setup lang="ts">
import { Button, Card, Input, PageHeader, Select } from '@/components/ui';import AppLayout from '@/layouts/AppLayout.vue';
import { formatRupiah } from '@/lib/format';import { Head, useForm } from '@inertiajs/vue3';import { computed } from 'vue';
const props = defineProps<{ accounts: { id: number; code: string; name: string }[] }>();

const accounts = props.accounts;
const form = useForm({
    date: new Date().toISOString().slice(0, 10), description: '', project_id: '', status: 'posted',
    lines: [{ account_id: '', debit: 0, credit: 0, memo: '' }, { account_id: '', debit: 0, credit: 0, memo: '' }],
});
const totalDebit = computed(() => form.lines.reduce((s, l) => s + Number(l.debit || 0), 0));
const totalCredit = computed(() => form.lines.reduce((s, l) => s + Number(l.credit || 0), 0));
const balanced = computed(() => Math.round(totalDebit.value * 100) === Math.round(totalCredit.value * 100));
const addLine = () => form.lines.push({ account_id: '', debit: 0, credit: 0, memo: '' });
const submit = () => { if (balanced.value) form.post('/accounting/journals'); };
</script>

<template>
    <Head title="Jurnal Manual" />
    <AppLayout>
        <PageHeader title="Jurnal Manual" back-href="/accounting/journals" />
        <Card>
            <form class="space-y-3" @submit.prevent="submit">
                <div class="grid gap-2 sm:grid-cols-3">
                    <Input v-model="form.date" type="date" required />
                    <Input v-model="form.description" placeholder="Deskripsi jurnal" class="sm:col-span-2" required />
                </div>
                <div class="grid gap-2 sm:grid-cols-2">
                    <Select v-model="form.status" :options="[{ value: 'posted', label: 'Langsung Posting' }, { value: 'draft', label: 'Draft' }]" />
                </div>
                <div v-for="(l, i) in form.lines" :key="i" class="grid gap-2 sm:grid-cols-12">
                    <Select v-model="l.account_id" :options="accounts.map((a) => ({ value: a.id, label: `${a.code} — ${a.name}` }))" placeholder="Akun" class="sm:col-span-7" />
                    <Input v-model.number="l.debit" type="number" step="0.01" placeholder="Debit" class="sm:col-span-2" />
                    <Input v-model.number="l.credit" type="number" step="0.01" placeholder="Kredit" class="sm:col-span-2" />
                    <Input v-model="l.memo" placeholder="Memo" class="sm:col-span-1" />
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <Button type="button" variant="outline" size="sm" @click="addLine">+ Baris</Button>
                    <p class="text-sm">Debit: <strong>{{ formatRupiah(totalDebit) }}</strong> · Kredit: <strong>{{ formatRupiah(totalCredit) }}</strong> <span :class="balanced ? 'text-emerald-600' : 'text-red-600'">{{ balanced ? 'Seimbang' : 'Tidak seimbang' }}</span></p>
                </div>
                <div class="flex justify-end"><Button type="submit" :disabled="!balanced || form.processing">Simpan Jurnal</Button></div>
            </form>
        </Card>
    </AppLayout>
</template>
