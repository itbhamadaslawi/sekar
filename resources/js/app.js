
import { createApp, h } from 'vue';
import { createInertiaApp } from '@inertiajs/vue3';
import { ZiggyVue } from 'ziggy-js';

import SplashScreen from './Components/SplashScreen.vue';

createInertiaApp({
    title: (title) => `${title} - SEKAR`,

    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.vue', {
            eager: true,
        });

        return pages[`./Pages/${name}.vue`];
    },

    setup({ el, App, props, plugin }) {
        createApp({
            render: () => h(App, props),
        })
            .use(plugin)
            .use(ZiggyVue)
            .component('SplashScreen', SplashScreen)
            .mount(el);

        document.getElementById('initial-loader')?.remove();
    },

    progress: {
        color: '#16a34a',
    },
});
