declare module '@inertiajs/vue3' {
    interface PageProps {
        appName: string;
        auth: {
            user: {
                id: number;
                name: string;
                email: string;
                roles: string[];
                permissions: string[];
                client_id: number | null;
            } | null;
        };
        flash: { success?: string | null; error?: string | null };
    }
}

declare module 'vue' {
    interface ComponentCustomProperties {
        $page: import('@inertiajs/vue3').Page;
    }
}


export {};
