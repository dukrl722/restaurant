<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3'

import { t } from '../lib/i18n'

const page = usePage()
const tabs = [
    { label: t('One day'), href: '/reservations', week: false },
    { label: t('Several days'), href: '/reservations/week', week: true },
]
</script>

<template>
    <nav :aria-label="t('How to reserve')" class="flex flex-wrap gap-2">
        <Link
            v-for="tab in tabs"
            :key="tab.href"
            :href="tab.href"
            :aria-current="(page.component === 'ReservationsWeek') === tab.week ? 'page' : undefined"
            class="flex min-h-11 items-center rounded-[10px] border border-line bg-surface px-5 font-semibold aria-[current=page]:border-leaf aria-[current=page]:bg-leaf aria-[current=page]:text-white"
        >
            {{ tab.label }}
        </Link>
    </nav>
</template>
