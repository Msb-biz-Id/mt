<script setup lang="ts">
import { Button, Card, Input, Modal, PageHeader, Pagination, Select } from '@/components/ui';import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';import { ref } from 'vue';
defineProps<{ users: { data: any[]; links: any[] }; roles: string[]; clients: { id: number; name: string }[]; projects: { id: number; code: string; title: string }[] }>();
const open = ref(false);

const form = useForm({ name: '', email: '', password: '', role: 'admin', client_id: '' });
const submit = () => form.post('/users', { onSuccess: () => { open.value = false; form.reset(); } });
const changeRole = (id: number, role: string) => useForm({ role }).put(`/users/${id}/role`, { preserveScroll: true });
const assignOpen = ref(false);
const assignUser = ref<any>(null);
const assignForm = useForm({ project_ids: [] as number[] });
const openAssign = (u: any) => { assignUser.value = u; assignForm.project_ids = (u.projects ?? []).map((p: any) => p.id); assignOpen.value = true; };
const submitAssign = () => assignForm.put(`/users/${assignUser.value.id}/projects`, { onSuccess: () => { assignOpen.value = false; } });
</script>

<template>
    <Head title="Pengguna & Role" />
    <AppLayout>
        <PageHeader title="Pengguna & Role (RBAC)" subtitle="6 role: direktur, manajer, akuntan, spv, admin, customer">
            <Button size="sm" @click="open = true">+ Pengguna</Button>
        </PageHeader>
        <Card>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-2 py-2 text-left">Nama</th><th class="px-2 py-2 text-left">Email</th><th class="px-2 py-2 text-left">Klien</th><th class="px-2 py-2 text-left">Role</th><th class="px-2 py-2 text-left">Proyek</th></tr></thead>
                    <tbody>
                        <tr v-for="u in users.data" :key="u.id" class="border-t border-slate-100">
                            <td class="px-2 py-1.5">{{ u.name }}</td><td class="px-2 py-1.5">{{ u.email }}</td><td class="px-2 py-1.5">{{ u.client?.name ?? '-' }}</td>
                            <td class="px-2 py-1.5">
                                <Select :model-value="u.roles?.[0]?.name" :options="roles.map((r) => ({ value: r, label: r }))" class="w-36" @update:model-value="(val) => changeRole(u.id, String(val))" />
                            </td>
                            <td class="px-2 py-1.5">
                                <span class="text-xs text-slate-500">{{ (u.projects ?? []).length }} proyek</span>
                                <button class="ml-2 text-xs underline" @click="openAssign(u)">Atur</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <Pagination :links="users.links" />
        </Card>

        <Modal :open="open" title="Pengguna Baru" @close="open = false">
            <form class="grid gap-3" @submit.prevent="submit">
                <Input v-model="form.name" placeholder="Nama" required /><Input v-model="form.email" type="email" placeholder="Email" required /><Input v-model="form.password" type="password" placeholder="Password" required />
                <Select v-model="form.role" :options="roles.map((r) => ({ value: r, label: r }))" />
                <Select v-model="form.client_id" :options="clients.map((c) => ({ value: c.id, label: c.name }))" placeholder="Klien (untuk customer)" />
                <Button type="submit">Simpan</Button>
            </form>
        </Modal>
        <Modal :open="assignOpen" :title="`Penugasan Proyek — ${assignUser?.name}`" @close="assignOpen = false">
            <div class="max-h-64 space-y-1 overflow-y-auto">
                <label v-for="pr in projects" :key="pr.id" class="flex items-center gap-2 rounded px-2 py-1 text-sm hover:bg-slate-50">
                    <input v-model="assignForm.project_ids" type="checkbox" :value="pr.id" class="rounded border-slate-300" />
                    <span>{{ pr.code }} — {{ pr.title }}</span>
                </label>
            </div>
            <div class="mt-3 flex justify-end"><Button size="sm" @click="submitAssign">Simpan</Button></div>
        </Modal>
    </AppLayout>
</template>
