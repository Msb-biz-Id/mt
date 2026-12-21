<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';</script>

<template>
    <Head title="Beranda" />
    <main class="mx-auto flex min-h-screen max-w-3xl flex-col justify-center px-6">
        <div class="mb-2 flex h-12 w-12 items-center justify-center rounded-xl bg-slate-900 text-sm font-bold text-white">MS</div>
        <h1 class="text-3xl font-bold tracking-tight text-slate-900">Sistem Manajemen Proyek, Monitoring & Keuangan</h1>
        <p class="mt-2 text-slate-600">PT. Multiverse Superior Construction — Outlet, RAB/HPP, SPK/BAST, Cost Control, Bank & Akuntansi.</p>
        <div class="mt-8 flex gap-3">
            <Link href="/login" class="rounded-lg bg-slate-900 px-5 py-2.5 text-sm font-medium text-white hover:bg-slate-700">Masuk</Link>
        </div>
    </main>
</template>
