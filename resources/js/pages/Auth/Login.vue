<script setup lang="ts">
import { Button, Input } from '@/components/ui';import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
const form = useForm({ email: '', password: '', remember: false });

const submit = () => form.post('/login', { onFinish: () => form.reset('password') });
</script>

<template>
    <Head title="Masuk" />
    <AuthLayout>
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="mb-4 text-lg font-semibold">Masuk</h2>
            <form class="space-y-4" @submit.prevent="submit">
                <div>
                    <label class="mb-1 block text-sm font-medium">Email</label>
                    <Input v-model="form.email" type="email" placeholder="nama@perusahaan.com" required />
                    <p v-if="form.errors.email" class="mt-1 text-xs text-red-600">{{ form.errors.email }}</p>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium">Password</label>
                    <Input v-model="form.password" type="password" required />
                    <p v-if="form.errors.password" class="mt-1 text-xs text-red-600">{{ form.errors.password }}</p>
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input v-model="form.remember" type="checkbox" class="rounded border-slate-300" />
                    Ingat saya
                </label>
                <Button type="submit" class="w-full" :disabled="form.processing">Masuk</Button>
            </form>
            <div class="mt-6 rounded-lg bg-slate-50 p-3 text-xs text-slate-600">
                <p class="mb-1 font-medium">Akun demo (password: <code>password</code>):</p>
                <p>direktur@multiverse.test · manajer@multiverse.test · akuntan@multiverse.test</p>
                <p>spv@multiverse.test · admin@multiverse.test · customer@multiverse.test</p>
            </div>
        </div>
    </AuthLayout>
</template>
