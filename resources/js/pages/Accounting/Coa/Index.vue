<script setup lang="ts">
import { Button, Card, Input, Modal, PageHeader, Select } from '@/components/ui';import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';import { ref } from 'vue';
defineProps<{ accounts: any[]; canManage: boolean }>();
const open = ref(false);
const form = useForm({ code: '', name: '', type: 'aset', normal_balance: 'debit', parent_id: '', is_header: false });
</script>

<template>
    <Head title="Chart of Accounts" />
    <AppLayout>
        <PageHeader title="Chart of Accounts (COA)" subtitle="Bagan akun bertingkat">
            <Button v-if="canManage" size="sm" @click="open = true">+ Akun</Button>
        </PageHeader>
        <Card>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-2 py-2 text-left">Kode</th><th class="px-2 py-2 text-left">Nama</th><th class="px-2 py-2 text-left">Tipe</th><th class="px-2 py-2 text-left">Saldo Normal</th><th class="px-2 py-2 text-center">Header</th></tr></thead>
                    <tbody>
                        <tr v-for="a in accounts" :key="a.id" class="border-t border-slate-100">
                            <td class="px-2 py-1.5 font-mono">{{ a.code }}</td><td class="px-2 py-1.5" :class="a.is_header ? 'font-semibold' : ''">{{ a.name }}</td><td class="px-2 py-1.5">{{ a.type }}</td><td class="px-2 py-1.5">{{ a.normal_balance }}</td><td class="px-2 py-1.5 text-center">{{ a.is_header ? 'Ya' : '-' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </Card>
        <Modal :open="open" title="Tambah Akun" @close="open = false">
            <form class="grid gap-3" @submit.prevent="form.post('/accounting/coa', { onSuccess: () => { open = false; form.reset(); } })">
                <Input v-model="form.code" placeholder="Kode akun" required />
                <Input v-model="form.name" placeholder="Nama akun" required />
                <Select v-model="form.type" :options="['aset', 'kewajiban', 'ekuitas', 'pendapatan', 'hpp', 'beban', 'pendapatan_lain', 'beban_lain'].map((t) => ({ value: t, label: t }))" />
                <Select v-model="form.normal_balance" :options="[{ value: 'debit', label: 'Debit' }, { value: 'kredit', label: 'Kredit' }]" />
                <Button type="submit">Simpan</Button>
            </form>
        </Modal>
    </AppLayout>
</template>
