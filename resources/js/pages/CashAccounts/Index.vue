<script setup lang="ts">
import { Button, Card, Input, Modal, PageHeader, Select, StatCard } from '@/components/ui';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatRupiah } from '@/lib/format';
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps<{
    accounts: { id: number; name: string; type: string; bank?: string; account_number?: string; opening_balance: number; balance: number }[];
    transactions: { id: number; date: string; description: string; cash_account?: { name: string }; amount: string; type: string }[];
    canManage: boolean;
}>();

const open = ref(false);
const cashForm = useForm({ name: '', type: 'kas_tunai', opening_balance: 0 });
const submit = () => cashForm.post('/cash-accounts', { onSuccess: () => { open.value = false; cashForm.reset(); } });
</script>

<template>
    <Head title="Akun Kas/Bank" />
    <AppLayout>
        <PageHeader title="Akun Kas/Bank" subtitle="Saldo per akun dan mutasi terbaru">
            <Button v-if="canManage" size="sm" @click="open = true">+ Akun</Button>
        </PageHeader>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <StatCard v-for="a in accounts" :key="a.id" :label="a.name" :value="formatRupiah(a.balance)" :hint="`${a.type}${a.bank ? ' · ' + a.bank : ''}`" tone="green" />
        </div>
        <Card class="mt-6" title="Mutasi Terbaru">
            <ul class="space-y-2 text-sm">
                <li v-for="t in transactions" :key="t.id" class="flex justify-between border-t border-slate-100 pt-2">
                    <span>{{ formatDate(t.date) }} · {{ t.description }} <span class="text-xs text-slate-400">{{ t.cash_account?.name }}</span></span>
                    <span :class="t.type === 'masuk' ? 'text-emerald-600' : 'text-red-600'">{{ formatRupiah(t.amount) }}</span>
                </li>
            </ul>
        </Card>

        <Modal :open="open" title="Akun Kas/Bank Baru" @close="open = false">
            <form class="grid gap-3" @submit.prevent="submit">
                <Input v-model="cashForm.name" placeholder="Nama akun" required />
                <Select v-model="cashForm.type" :options="[{ value: 'kas_tunai', label: 'Kas Tunai' }, { value: 'bank', label: 'Bank' }, { value: 'e_wallet', label: 'E-Wallet' }]" />
                <Input v-model.number="cashForm.opening_balance" type="number" placeholder="Saldo awal" />
                <Button type="submit">Simpan</Button>
            </form>
        </Modal>
    </AppLayout>
</template>
