<script setup lang="ts">
import { Badge, Button, Card, PageHeader } from '@/components/ui';import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatRupiah } from '@/lib/format';import { Head, useForm } from '@inertiajs/vue3';
const props = defineProps<{ entry: any; canPost: boolean }>();
const post = () => useForm({}).post(`/accounting/journals/${props.entry.id}/post`, { preserveScroll: true });
const voidEntry = () => { if (confirm('Void jurnal ini?')) useForm({}).post(`/accounting/journals/${props.entry.id}/void`, { preserveScroll: true }); };
</script>

<template>
    <Head :title="entry.number" />
    <AppLayout>
        <PageHeader :title="entry.number" :subtitle="`${formatDate(entry.date)} · ${entry.description}`" back-href="/accounting/journals">
            <Badge :tone="entry.status === 'posted' ? 'green' : 'amber'">{{ entry.status }}</Badge>
            <Button v-if="canPost" size="sm" @click="post">Posting</Button>
            <Button v-if="canPost" size="sm" variant="destructive" @click="voidEntry">Void</Button>
        </PageHeader>
        <Card>
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-2 py-2 text-left">Akun</th><th class="px-2 py-2 text-right">Debit</th><th class="px-2 py-2 text-right">Kredit</th><th class="px-2 py-2 text-left">Memo</th></tr></thead>
                <tbody>
                    <tr v-for="l in entry.lines" :key="l.id" class="border-t border-slate-100">
                        <td class="px-2 py-1.5">{{ l.account?.code }} — {{ l.account?.name }}</td><td class="px-2 py-1.5 text-right">{{ formatRupiah(l.debit) }}</td><td class="px-2 py-1.5 text-right">{{ formatRupiah(l.credit) }}</td><td class="px-2 py-1.5">{{ l.memo }}</td>
                    </tr>
                </tbody>
            </table>
        </Card>
    </AppLayout>
</template>
