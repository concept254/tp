import './bootstrap';
import '../css/app.css';

import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

createInertiaApp({
    title: (title) => (title ? `${title} · TEE Properties` : 'TEE Properties'),
    resolve: async (name) => {
        const pages = import.meta.glob('./Pages/**/*.vue');
        const page = await pages[`./Pages/${name}.vue`]();
        page.default.layout ??= name.startsWith('Auth/') ? undefined : AppLayout;
        return page;
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) }).use(plugin).mount(el);
        const boot = document.getElementById('boot');
        if (boot) { boot.classList.add('done'); setTimeout(() => boot.remove(), 450); }
    },
    progress: { color: '#ed1e24', showSpinner: false },
});
