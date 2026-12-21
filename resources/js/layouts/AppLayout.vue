<script setup lang="ts">
import FlashToaster from '@/components/FlashToaster.vue';
import { usePermissions } from '@/composables/usePermissions';import { Link, usePage } from '@inertiajs/vue3';import {
    BarChart3, BookOpen, Building2, ClipboardCheck, FileText, Landmark, LayoutDashboard,
    LogOut, Package, Receipt, Settings, TrendingUp, Users, Wallet,
} from 'lucide-vue-next';
import { computed } from 'vue';
const page = usePage();
const { user, can, hasRole } = usePermissions();

const userInitials = computed(() => ((user.value as any)?.name ?? 'U').split(' ').map((p: string) => p[0]).join('').slice(0, 2).toUpperCase());
const roleLabel = computed(() => (user.value as any)?.roles?.[0] ?? 'user');

const nav = computed(() => {
    const items: { href: string; label: string; icon: unknown; show: boolean }[] = [
        { href: '/dashboard', label: 'Dashboard', icon: LayoutDashboard, show: true },
        { href: '/notifications', label: 'Notifikasi', icon: LayoutDashboard, show: true },
        { href: '/outlets', label: 'Outlet', icon: Building2, show: can('outlet.view') },
        { href: '/projects', label: 'Proyek', icon: ClipboardCheck, show: can('project.view') },
        { href: '/materials', label: 'Material', icon: Package, show: hasRole('admin', 'manajer', 'akuntan', 'spv', 'direktur') },
        { href: '/finance', label: 'Keuangan', icon: Wallet, show: can('finance.view') || can('finance.manage') },
        { href: '/recurring', label: 'Biaya Rutin', icon: TrendingUp, show: can('finance.view') || can('finance.manage') },
        { href: '/banks', label: 'Bank & Kas', icon: Landmark, show: can('finance.view') || can('bank.manage') },
        { href: '/contracts', label: 'Kontrak & Termin', icon: FileText, show: can('contract.view') && !hasRole('customer') },
        { href: '/invoices', label: 'Invoice', icon: Receipt, show: can('invoice.view') },
        { href: '/spks', label: 'SPK', icon: FileText, show: can('spk.view') },
        { href: '/templates', label: 'Template SPK/BAST', icon: FileText, show: can('template.manage') || can('spk.view') },
        { href: '/basts', label: 'BAST', icon: FileText, show: can('spk.view') },
        { href: '/payables', label: 'Hutang Supplier', icon: TrendingUp, show: can('finance.view') || can('finance.manage') },
        { href: '/cost-control', label: 'Cost Control', icon: BarChart3, show: can('finance.view_margin') || can('report.view') },
        { href: '/reports', label: 'Laporan', icon: TrendingUp, show: can('report.view') },
        { href: '/accounting/journals', label: 'Akuntansi', icon: BookOpen, show: can('accounting.report.view') || can('accounting.journal.post') },
        { href: '/master', label: 'Master Data', icon: Settings, show: can('master.manage') || hasRole('admin', 'manajer', 'direktur') },
        { href: '/imports', label: 'Import RAB', icon: Settings, show: can('project.manage') },
        { href: '/users', label: 'Pengguna & Role', icon: Users, show: can('user.manage') },
        { href: '/audit', label: 'Audit Trail', icon: Users, show: can('audit.view') },
    ];

    return items.filter((i) => i.show);
});

const isActive = (href: string) => page.url === href || (href !== '/dashboard' && page.url.startsWith(href));
</script>

<template>
    <div class="flex min-h-screen bg-slate-50 text-slate-900">
        <aside class="hidden w-64 shrink-0 flex-col border-r border-slate-200 bg-white lg:flex">
            <div class="flex items-center gap-2 border-b border-slate-100 px-5 py-4">
                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-900 text-xs font-bold text-white">MS</div>
                <div>
                    <p class="text-sm font-bold leading-tight">Multiverse</p>
                    <p class="text-[11px] text-slate-500">Project & Finance</p>
                </div>
            </div>
            <nav class="flex-1 space-y-0.5 overflow-y-auto p-3">
                <Link
                    v-for="item in nav"
                    :key="item.href"
                    :href="item.href"
                    class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium transition"
                    :class="isActive(item.href) ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'"
                >
                    <component :is="item.icon" class="h-4 w-4" />
                    {{ item.label }}
                </Link>
            </nav>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="flex items-center justify-between border-b border-slate-200 bg-white px-4 py-3 lg:px-6">
                <div class="flex items-center gap-2 text-sm text-slate-500">
                    <span class="font-medium text-slate-900">PT Multiverse Superior Construction</span>
                </div>
                <div class="flex items-center gap-3">
                    <div class="text-right">
                        <Link href="/profile" class="text-sm font-medium leading-tight hover:underline">{{ (user as any)?.name }}</Link>
                        <p class="text-xs capitalize text-slate-500">{{ roleLabel }}</p>
                    </div>
                    <div class="flex h-9 w-9 items-center justify-center rounded-full bg-slate-900 text-xs font-bold text-white">{{ userInitials }}</div>
                    <Link href="/logout" method="post" as="button" class="rounded-lg border border-slate-200 p-2 text-slate-500 hover:bg-slate-100" aria-label="Keluar">
                        <LogOut class="h-4 w-4" />
                    </Link>
                </div>
            </header>
            <main class="flex-1 p-4 lg:p-6">
                <slot />
            </main>
        </div>
        <FlashToaster />
    </div>
</template>
