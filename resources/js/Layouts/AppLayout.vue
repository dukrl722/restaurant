<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3'
import { computed } from 'vue'

import ThemeToggle from '../Components/ThemeToggle.vue'
import { useUser } from '../lib/auth'
import { t } from '../lib/i18n'
import { brl } from '../lib/money'
import type { Role } from '../types'

interface NavLink {
    label: string
    href: string
}

defineProps<{ title: string }>()

const page = usePage()
const user = useUser()
const links = computed(() => {
    const byRole: Record<Role, NavLink[]> = {
        attendant: [
            { label: t('Reservations'), href: '/admin/reservations' },
            { label: t('Entrance'), href: '/admin/entries/create' },
            { label: t('My account'), href: '/account' },
        ],
        admin: [
            { label: t('Menu'), href: '/admin/menu' },
            { label: t('Reservations'), href: '/admin/reservations' },
            { label: t('Entrance'), href: '/admin/entries/create' },
            { label: t('Prices and times'), href: '/admin/settings' },
            { label: t('Customers'), href: '/admin/customers' },
            { label: t('Team'), href: '/admin/team' },
            { label: t('Cash register'), href: '/admin/cash' },
            { label: t('Reports'), href: '/admin/reports' },
            { label: t('My account'), href: '/account' },
        ],
        customer: [
            { label: t('Reserve'), href: '/reservations' },
            { label: t('My code'), href: '/barcode' },
            { label: t('History'), href: '/history' },
            { label: t('My account'), href: '/account' },
        ],
    }
    return byRole[user.value.role]
})
</script>

<template>
    <Head :title="title" />
    <header class="border-b border-line bg-surface">
        <div class="mx-auto flex max-w-[1160px] flex-wrap items-center justify-between gap-x-4 gap-y-1 px-6 py-3">
            <div class="font-display text-xl font-bold">{{ $page.props.appName }}</div>
            <div
                class="flex min-w-0 items-center gap-1 text-ink-soft"
                :class="{ 'lg:order-last': user.role !== 'admin' }"
            >
                <ThemeToggle />
                <span v-if="user.role !== 'customer'" class="max-w-[104px] truncate sm:max-w-xs">{{ user.name }}</span>
                <template v-else
                    ><span class="max-sm:sr-only">{{ t('Balance') }}</span>
                    <strong class="text-xl text-ink tabular-nums">{{ brl(user.balance) }}</strong></template
                >
            </div>
            <nav
                :aria-label="t('Main')"
                :class="{ 'lg:w-auto': user.role !== 'admin' }"
                class="-mx-2 flex w-full flex-wrap gap-1"
            >
                <Link
                    v-for="link in links"
                    :key="link.href"
                    :href="link.href"
                    :aria-current="page.url.startsWith(link.href) ? 'page' : undefined"
                    class="relative flex min-h-11 items-center rounded-lg px-2 font-medium text-ink-soft aria-[current=page]:bg-leaf-soft aria-[current=page]:font-semibold aria-[current=page]:text-leaf-strong"
                >
                    {{ link.label }}</Link
                >
                <Link
                    href="/login"
                    method="delete"
                    as="button"
                    class="min-h-11 rounded-lg px-2 font-medium text-ink-soft"
                    >{{ t('Sign out') }}</Link
                >
            </nav>
        </div>
    </header>
    <main class="mx-auto flex max-w-[1160px] flex-col gap-7 px-6 pt-8 pb-12">
        <h1 class="font-display text-4xl leading-[1.15] font-bold">{{ title }}</h1>
        <p
            v-if="page.props.status"
            role="status"
            class="rounded-xl bg-leaf-soft px-4 py-3 font-semibold text-leaf-strong"
        >
            {{ page.props.status }}
        </p>
        <slot />
    </main>
</template>
