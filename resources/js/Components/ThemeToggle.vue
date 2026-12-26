<script setup lang="ts">
import { t } from '../lib/i18n'
import { isDark, toggleTheme } from '../lib/theme'
</script>

<template>
    <button
        type="button"
        :aria-label="t('Dark theme')"
        :aria-pressed="isDark"
        :title="isDark ? t('Use light theme') : t('Use dark theme')"
        class="flex size-11 flex-none items-center justify-center rounded-lg"
        @click="toggleTheme"
    >
        <svg
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
            class="size-[22px]"
        >
            <template v-if="isDark">
                <circle cx="12" cy="12" r="4" />
                <path
                    d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"
                />
            </template>
            <path v-else d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5Z" />
        </svg>
    </button>
</template>
