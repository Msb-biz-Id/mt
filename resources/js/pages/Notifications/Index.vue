<script setup lang="ts">
import { Badge, PageHeader } from '@/components/ui';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps<{ notifications: { type: string; level: string; title: string; body: string; href: string }[] }>();
</script>

<template>
    <Head title="Notifikasi" />
    <AppLayout>
        <PageHeader title="Notifikasi" subtitle="Jatuh tempo invoice & hutang, SPK/BAST menunggu TTD, timeline terlambat, saldo minus" />
        <div class="space-y-2">
            <Link v-for="(n, i) in notifications" :key="i" :href="n.href" class="flex items-start justify-between gap-3 rounded-xl border border-slate-200 bg-white p-3 hover:border-slate-400">
                <div>
                    <p class="text-sm font-medium">{{ n.title }}</p>
                    <p class="text-xs text-slate-500">{{ n.body }}</p>
                </div>
                <Badge :tone="n.level === 'red' ? 'red' : 'amber'">{{ n.type }}</Badge>
            </Link>
            <p v-if="notifications.length === 0" class="rounded-xl border border-dashed border-slate-300 p-10 text-center text-sm text-slate-400">Tidak ada notifikasi.</p>
        </div>
    </AppLayout>
</template>
