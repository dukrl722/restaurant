import { createInertiaApp } from '@inertiajs/vue3'
import { createApp, h, type DefineComponent } from 'vue'

import { loadMessages } from './lib/i18n'

const pages = import.meta.glob<{ default: DefineComponent }>('./pages/**/*.vue')

createInertiaApp({
    title: (title) => (title ? `${title} · Restaurante` : 'Restaurante'),
    resolve: async (name) => {
        await loadMessages()
        return (await pages[`./pages/${name}.vue`]()).default
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el)
    },
    progress: { color: '#f0b429' },
})
