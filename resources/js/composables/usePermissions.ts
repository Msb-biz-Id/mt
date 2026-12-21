import { usePage } from '@inertiajs/vue3';import { computed } from 'vue';
export function usePermissions() {
    const page = usePage();
    const user = computed(() => (page.props as any).auth?.user ?? null);
    const permissions = computed<string[]>(() => (user.value as any)?.permissions ?? []);
    const roles = computed<string[]>(() => (user.value as any)?.roles ?? []);

    const can = (permission: string): boolean => permissions.value.includes(permission);
    const hasRole = (...names: string[]): boolean => names.some((r) => roles.value.includes(r));

    return { user, can, hasRole, roles, permissions };
}
