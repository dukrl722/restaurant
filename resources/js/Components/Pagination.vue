<script setup lang="ts">
import { Link } from '@inertiajs/vue3'

import { t } from '../lib/i18n'
import type { Paginated } from '../types'

defineProps<{ page: Paginated<unknown> }>()
</script>

<template>
    <nav v-if="page.last_page > 1" :aria-label="t('Pages')" class="flex items-center gap-4">
        <Link
            v-if="page.prev_page_url"
            :href="page.prev_page_url"
            class="flex min-h-11 items-center font-semibold text-leaf"
            >{{ t('Previous') }}</Link
        >
        <span>{{ t('Page :current of :last', { current: page.current_page, last: page.last_page }) }}</span>
        <Link
            v-if="page.next_page_url"
            :href="page.next_page_url"
            class="flex min-h-11 items-center font-semibold text-leaf"
            >{{ t('Next') }}</Link
        >
    </nav>
</template>
