import '../css/app.css';
import './bootstrap';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import { reveal } from './directives/reveal';
import AppIcon from './Components/AppIcon.vue';
import { translate } from './i18n/catalogs';

const appName = import.meta.env.VITE_APP_NAME || 'Arsip Dokumen Grogol Selatan';

createInertiaApp({
    title: (title) => (title ? `${title} · ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        const app = createApp({ render: () => h(App, props) });
        app.config.globalProperties.$t = function (key, replacements) {
            return translate(this.$page?.props?.locale ?? 'id', key, replacements);
        };

        return app
            .use(plugin)
            .use(ZiggyVue)
            .directive('reveal', reveal)
            .component('AppIcon', AppIcon)
            .mount(el);
    },
    progress: {
        color: '#2E6BE6',
    },
});
