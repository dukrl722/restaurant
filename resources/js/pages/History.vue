<script setup lang="ts">
import { Link } from '@inertiajs/vue3'

import BalanceTable from '../Components/BalanceTable.vue'
import DishRating from '../Components/DishRating.vue'
import Pagination from '../Components/Pagination.vue'
import AppLayout from '../Layouts/AppLayout.vue'
import type { BalanceEntry, Paginated, RateableDish } from '../types'

defineProps<{
    type: string | null
    types: { key: string; name: string }[]
    entries: Paginated<BalanceEntry>
    ratings: RateableDish[]
}>()
</script>

<template>
    <AppLayout title="Histórico">
        <section
            v-if="ratings.length"
            aria-labelledby="ratings-title"
            class="max-w-[720px] rounded-xl border border-line bg-white px-5 pt-5 pb-1"
        >
            <h2 id="ratings-title" class="text-lg font-bold">O que você achou?</h2>
            <p class="text-[15px] text-ink-soft">
                Avalie em até 7 dias. O restaurante vê a nota e o comentário sem o seu nome.
            </p>
            <ul>
                <DishRating v-for="item in ratings" :key="item.id" :item="item" />
            </ul>
        </section>
        <nav aria-label="Filtrar por tipo" class="flex flex-wrap gap-2">
            <Link
                v-for="item in [{ key: null, name: 'Todos' }, ...types]"
                :key="item.key ?? 'all'"
                :href="item.key ? `/historico?tipo=${item.key}` : '/historico'"
                :aria-current="item.key === type ? 'true' : undefined"
                class="flex min-h-11 items-center rounded-[10px] border border-line bg-white px-4 font-semibold aria-[current=true]:border-leaf aria-[current=true]:bg-leaf aria-[current=true]:text-white"
            >
                {{ item.name }}
            </Link>
        </nav>
        <BalanceTable v-if="entries.data.length" :entries="entries.data" />
        <p v-else class="rounded-xl border border-line bg-white p-6">Nenhum movimento por aqui.</p>
        <Pagination :page="entries" />
    </AppLayout>
</template>
