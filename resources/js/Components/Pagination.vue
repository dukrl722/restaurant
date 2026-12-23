<script setup lang="ts">
import { Link } from '@inertiajs/vue3'

import type { Paginated } from '../types'

defineProps<{ page: Paginated<unknown> }>()
</script>

<template>
    <nav v-if="page.last_page > 1" aria-label="Páginas" class="flex items-center gap-4">
        <Link
            v-if="page.prev_page_url"
            :href="page.prev_page_url"
            class="flex min-h-11 items-center font-semibold text-leaf"
            >Anterior</Link
        >
        <span>Página {{ page.current_page }} de {{ page.last_page }}</span>
        <Link
            v-if="page.next_page_url"
            :href="page.next_page_url"
            class="flex min-h-11 items-center font-semibold text-leaf"
            >Próxima</Link
        >
    </nav>
</template>
