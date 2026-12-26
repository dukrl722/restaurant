import { computed, ref } from 'vue'

type Theme = 'light' | 'dark'

const root = document.documentElement
const device = globalThis.matchMedia('(prefers-color-scheme: dark)')
const deviceTheme = ref<Theme>(device.matches ? 'dark' : 'light')
const chosen = ref(root.dataset.theme as Theme | undefined)

const remember = (theme: Theme | undefined) => {
    document.cookie = `theme=${theme ?? ''}; path=/; max-age=${theme ? 60 * 60 * 24 * 365 : 0}; samesite=lax`
}

device.addEventListener('change', (event) => {
    deviceTheme.value = event.matches ? 'dark' : 'light'
})

// Safari keeps script cookies for a few days only, so each visit renews the choice.
if (chosen.value) {
    remember(chosen.value)
}

export const isDark = computed(() => (chosen.value ?? deviceTheme.value) === 'dark')

export const toggleTheme = () => {
    const next: Theme = isDark.value ? 'light' : 'dark'
    chosen.value = next === deviceTheme.value ? undefined : next
    if (chosen.value) {
        root.dataset.theme = chosen.value
    } else {
        delete root.dataset.theme
    }
    remember(chosen.value)
}
