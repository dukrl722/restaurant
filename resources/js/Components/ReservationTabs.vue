<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3'

const page = usePage()
const tabs = [
    { label: 'Um dia', href: '/reservas', week: false },
    { label: 'Vários dias', href: '/reservas/semana', week: true },
]
</script>

<template>
    <nav aria-label="Como reservar" class="flex flex-wrap gap-2">
        <Link
            v-for="tab in tabs"
            :key="tab.href"
            :href="tab.href"
            :aria-current="(page.component === 'ReservationsWeek') === tab.week ? 'page' : undefined"
            class="flex min-h-11 items-center rounded-[10px] border border-line bg-white px-5 font-semibold aria-[current=page]:border-leaf aria-[current=page]:bg-leaf aria-[current=page]:text-white"
        >
            {{ tab.label }}
        </Link>
    </nav>
</template>
