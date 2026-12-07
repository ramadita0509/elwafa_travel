
import '../css/app.css';

import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import { router } from '@inertiajs/vue3';

const appName = import.meta.env.VITE_APP_NAME || 'Laravel';

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) => resolvePageComponent(`./Pages/${name}.vue`, import.meta.glob('./Pages/**/*.vue')),
    setup({ el, App, props, plugin }) {
        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);
    },
    progress: {
        color: '#F4821F',
    },
});

// Halaman yang boleh disalin. Sesuaikan dengan nama route-mu.
const COPYABLE_ROUTES = ['bookings.*', 'invoices.*', 'invoice.*'];

function updateCopyMode() {
    const allowed = COPYABLE_ROUTES.some((pattern) => route().current(pattern));
    document.body.dataset.copy = allowed ? 'on' : 'off';
}

updateCopyMode();
router.on('navigate', updateCopyMode);

const isField = (e) => e.target.closest?.('input, textarea, [contenteditable]');
const copyAllowed = () => document.body.dataset.copy === 'on';

['contextmenu', 'copy', 'cut'].forEach((type) => {
    document.addEventListener(type, (e) => {
        if (!copyAllowed() && !isField(e)) e.preventDefault();
    });
});
