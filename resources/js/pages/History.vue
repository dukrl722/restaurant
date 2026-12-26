<script setup lang="ts">
import { Link } from '@inertiajs/vue3'

import BalanceTable from '../Components/BalanceTable.vue'
import DishRating from '../Components/DishRating.vue'
import Pagination from '../Components/Pagination.vue'
import AppLayout from '../Layouts/AppLayout.vue'
import { t } from '../lib/i18n'
import type { BalanceEntry, Paginated, RateableDish } from '../types'

defineProps<{
    type: string | null
    types: { key: string; name: string }[]
    entries: Paginated<BalanceEntry>
    ratings: RateableDish[]
}>()
</script>

<template>
    <AppLayout :title="t('History')">
        <section
            v-if="ratings.length"
            aria-labelledby="ratings-title"
            class="max-w-[720px] rounded-xl border border-line bg-surface px-5 pt-5 pb-1"
        >
            <h2 id="ratings-title" class="text-lg font-bold">{{ t('What did you think?') }}</h2>
            <p class="text-[15px] text-ink-soft">
                {{ t('Rate within 7 days. The restaurant sees the rating and the comment without your name.') }}
            </p>
            <ul>
                <DishRating v-for="item in ratings" :key="item.id" :item="item" />
            </ul>
        </section>
        <nav :aria-label="t('Filter by type')" class="flex flex-wrap gap-2">
            <Link
                v-for="item in [{ key: null, name: t('All') }, ...types]"
                :key="item.key ?? 'all'"
                :href="item.key ? `/historico?tipo=${item.key}` : '/historico'"
                :aria-current="item.key === type ? 'true' : undefined"
                class="flex min-h-11 items-center rounded-[10px] border border-line bg-surface px-4 font-semibold aria-[current=true]:border-leaf aria-[current=true]:bg-leaf aria-[current=true]:text-white"
            >
                {{ item.name }}
            </Link>
        </nav>
        <BalanceTable v-if="entries.data.length" :entries="entries.data" />
        <p v-else class="rounded-xl border border-line bg-surface p-6">{{ t('No entries here.') }}</p>
        <Pagination :page="entries" />
    </AppLayout>
</template>
