import '@fontsource/instrument-sans/400.css';
import '@fontsource/instrument-sans/500.css';
import '@fontsource/instrument-sans/600.css';
import '@fontsource/instrument-sans/700.css';
import '@fontsource/jetbrains-mono/500.css';
import '@fontsource/jetbrains-mono/600.css';

import { createInertiaApp, type ResolvedComponent } from '@inertiajs/svelte';
import { mount } from 'svelte';

createInertiaApp({
    title: (title) => (title ? `${title} - Playground Management` : 'Playground Management'),
    resolve: (name) => {
        const pages = import.meta.glob<ResolvedComponent>('./Pages/**/*.svelte', { eager: true });
        return pages[`./Pages/${name}.svelte`];
    },
    setup({ el, App, props }) {
        if (el) {
            mount(App, { target: el, props });
        }
    },
    progress: {
        color: '#4B5563',
    },
});
