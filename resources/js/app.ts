import { createInertiaApp } from '@inertiajs/vue3';import { createApp, h, type DefineComponent } from 'vue';import '../css/app.css';
import './bootstrap';

const appName = import.meta.env.VITE_APP_NAME || 'Multiverse Project';
const pages = import.meta.glob('./pages/**/*.vue');

function resolvePage(name: string) {
    const path = `./pages/${name}.vue`;
    const loader = pages[path];

    if (!loader) {
        throw new Error(`Page not found: ${name}`);
    }

    return loader();
}

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) => resolvePage(name) as Promise<DefineComponent>,
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);
    },
    progress: { color: '#1d4ed8' },
});
