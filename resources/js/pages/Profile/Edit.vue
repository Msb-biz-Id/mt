<script setup lang="ts">
import { Button, Card, Input, PageHeader } from '@/components/ui';
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps<{ user: { id: number; name: string; email: string } }>();

const profileForm = useForm({ name: props.user.name, email: props.user.email });
const passwordForm = useForm({ current_password: '', password: '', password_confirmation: '' });
const saveProfile = () => profileForm.put('/profile', { preserveScroll: true });
const savePassword = () => passwordForm.put('/profile/password', { preserveScroll: true, onSuccess: () => passwordForm.reset() });
</script>

<template>
    <Head title="Profil Saya" />
    <AppLayout>
        <PageHeader title="Profil Saya" subtitle="Ubah data akun & password" />
        <div class="grid gap-4 lg:grid-cols-2">
            <Card title="Informasi Profil">
                <form class="grid gap-3" @submit.prevent="saveProfile">
                    <Input v-model="profileForm.name" placeholder="Nama" required />
                    <Input v-model="profileForm.email" type="email" placeholder="Email" required />
                    <p v-if="profileForm.errors.email" class="text-xs text-red-600">{{ profileForm.errors.email }}</p>
                    <Button type="submit" :disabled="profileForm.processing">Simpan Profil</Button>
                </form>
            </Card>
            <Card title="Ubah Password">
                <form class="grid gap-3" @submit.prevent="savePassword">
                    <Input v-model="passwordForm.current_password" type="password" placeholder="Password saat ini" required />
                    <Input v-model="passwordForm.password" type="password" placeholder="Password baru" required />
                    <Input v-model="passwordForm.password_confirmation" type="password" placeholder="Konfirmasi password baru" required />
                    <p v-if="passwordForm.errors.current_password" class="text-xs text-red-600">{{ passwordForm.errors.current_password }}</p>
                    <Button type="submit" :disabled="passwordForm.processing">Simpan Password</Button>
                </form>
            </Card>
        </div>
    </AppLayout>
</template>
