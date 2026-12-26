<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3'
import { computed, ref } from 'vue'

import MealsChart from '../../Components/MealsChart.vue'
import SecondaryButton from '../../Components/SecondaryButton.vue'
import Stars from '../../Components/Stars.vue'
import TextField from '../../Components/TextField.vue'
import AppLayout from '../../Layouts/AppLayout.vue'
import { t, tc } from '../../lib/i18n'
import { brl, number } from '../../lib/money'
import type { SalesPoint } from '../../types'

const props = defineProps<{
    from: string
    to: string
    presets: { label: string; from: string; to: string }[]
    totals: {
        meals: number
        revenue: number
        lateFees: number
        credits: number
        creditEntries: number
        withdrawn: number
        cancelled: number
        notCollected: number
        openBalance: number
    }
    grouping: 'day' | 'month'
    series: SalesPoint[]
    dishes: { name: string; quantity: number }[]
    ratings: { name: string; average: number; count: number }[]
    comments: { dish: string; rating: number; comment: string }[]
}>()

const base = '/administracao/relatorios'
const files = [
    { path: 'vendas.csv', label: t('Download sales') },
    { path: 'saldo.csv', label: t('Download balance entries') },
]
const from = ref(props.from)
const to = ref(props.to)
const apply = () =>
    router.get(base, { de: from.value, ate: to.value }, { preserveScroll: true, preserveState: 'errors' })

const counted = (key: string, count: number) => tc(key, count, { count: number(count) })

const tiles = computed(() => {
    const { totals } = props
    return [
        {
            label: t('Meals sold'),
            value: number(totals.meals),
            note: `${counted(':count not collected|:count not collected', totals.notCollected)}, ${counted(':count cancelled|:count cancelled', totals.cancelled)}`,
        },
        {
            label: t('Meal revenue'),
            value: brl(totals.revenue),
            note: totals.lateFees
                ? t('Includes :amount in late fees', { amount: brl(totals.lateFees) })
                : t('No late fees'),
        },
        {
            label: t('Credits added'),
            value: brl(totals.credits),
            note:
                counted(':count entry|:count entries', totals.creditEntries) +
                (totals.withdrawn ? `, ${t(':amount withdrawn', { amount: brl(totals.withdrawn) })}` : ''),
        },
        { label: t('Customer balances today'), value: brl(totals.openBalance), note: t('Credits not used yet') },
    ]
})
const oneDecimal = new Intl.NumberFormat('pt-BR', { minimumFractionDigits: 1, maximumFractionDigits: 1 })
const filled = computed(() => props.series.filter((item) => item.lunch + item.dinner > 0))
</script>

<template>
    <AppLayout :title="t('Reports')">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <nav :aria-label="t('Period')" class="flex flex-wrap gap-2">
                <Link
                    v-for="preset in presets"
                    :key="preset.label"
                    :href="`${base}?de=${preset.from}&ate=${preset.to}`"
                    :aria-current="preset.from === props.from && preset.to === props.to ? 'true' : undefined"
                    class="flex min-h-11 items-center rounded-[10px] border border-line bg-surface px-4 font-semibold aria-[current=true]:border-leaf aria-[current=true]:bg-leaf aria-[current=true]:text-white"
                >
                    {{ preset.label }}
                </Link>
            </nav>
            <form class="flex flex-wrap items-start gap-3" @submit.prevent="apply">
                <TextField v-model="from" :label="t('From')" type="date" required :error="$page.props.errors.de" />
                <TextField v-model="to" :label="t('To')" type="date" required :error="$page.props.errors.ate" />
                <SecondaryButton type="submit" class="mt-8 min-h-[52px]">{{ t('View period') }}</SecondaryButton>
            </form>
        </div>

        <dl class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div
                v-for="tile in tiles"
                :key="tile.label"
                class="flex flex-col gap-1 rounded-xl border border-line bg-surface p-5"
            >
                <dt class="text-ink-soft">{{ tile.label }}</dt>
                <dd class="text-[28px] leading-tight font-semibold">{{ tile.value }}</dd>
                <dd class="text-[15px] text-ink-soft">{{ tile.note }}</dd>
            </div>
        </dl>

        <p v-if="!totals.meals" class="rounded-xl border border-line bg-surface p-6">
            {{ t('No meals sold in this period.') }}
        </p>
        <template v-else>
            <section class="flex flex-col gap-4 rounded-xl border border-line bg-surface p-5">
                <h2 class="text-lg font-bold">{{ grouping === 'day' ? t('Meals per day') : t('Meals per month') }}</h2>
                <MealsChart :series="series" />
                <details>
                    <summary class="flex min-h-11 cursor-pointer items-center font-semibold text-link">
                        {{ t('View as table') }}
                    </summary>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[480px] text-left tabular-nums">
                            <thead class="border-b border-line text-sm text-ink-soft">
                                <tr>
                                    <th scope="col" class="py-2.5 pr-4 font-semibold">
                                        {{ grouping === 'day' ? t('Day') : t('Month') }}
                                    </th>
                                    <th scope="col" class="px-4 py-2.5 text-right font-semibold">{{ t('Lunch') }}</th>
                                    <th scope="col" class="px-4 py-2.5 text-right font-semibold">{{ t('Dinner') }}</th>
                                    <th scope="col" class="px-4 py-2.5 text-right font-semibold">{{ t('Total') }}</th>
                                    <th scope="col" class="py-2.5 pl-4 text-right font-semibold">{{ t('Amount') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="item in filled" :key="item.key" class="border-b border-line last:border-0">
                                    <td class="py-2.5 pr-4">{{ item.label }}</td>
                                    <td class="px-4 py-2.5 text-right">{{ number(item.lunch) }}</td>
                                    <td class="px-4 py-2.5 text-right">{{ number(item.dinner) }}</td>
                                    <td class="px-4 py-2.5 text-right font-semibold">
                                        {{ number(item.lunch + item.dinner) }}
                                    </td>
                                    <td class="py-2.5 pl-4 text-right">{{ brl(item.revenue) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </details>
            </section>

            <section class="flex flex-col gap-4 rounded-xl border border-line bg-surface p-5">
                <h2 class="text-lg font-bold">{{ t('Most ordered dishes') }}</h2>
                <ol class="flex flex-col gap-3">
                    <li
                        v-for="dish in dishes"
                        :key="dish.name"
                        class="grid items-center gap-x-4 gap-y-1 sm:grid-cols-[240px_1fr]"
                    >
                        <span>{{ dish.name }}</span>
                        <span class="flex items-center gap-2.5">
                            <span
                                class="h-4 rounded-r-[4px] bg-leaf"
                                :style="{ width: `${(dish.quantity / dishes[0].quantity) * 85}%` }"
                            />
                            <span class="font-semibold">{{ number(dish.quantity) }}</span>
                        </span>
                    </li>
                </ol>
            </section>

            <section class="flex flex-col gap-4 rounded-xl border border-line bg-surface p-5">
                <h2 class="text-lg font-bold">{{ t('Dish ratings') }}</h2>
                <p v-if="!ratings.length" class="text-ink-soft">{{ t('No ratings in this period.') }}</p>
                <table v-else class="w-full max-w-[640px] text-left tabular-nums">
                    <thead class="border-b border-line text-sm text-ink-soft">
                        <tr>
                            <th scope="col" class="py-2.5 pr-4 font-semibold">{{ t('Dish') }}</th>
                            <th scope="col" class="px-4 py-2.5 text-right font-semibold">{{ t('Average rating') }}</th>
                            <th scope="col" class="py-2.5 pl-4 text-right font-semibold">{{ t('Ratings') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="dish in ratings" :key="dish.name" class="border-b border-line last:border-0">
                            <th scope="row" class="py-2.5 pr-4 font-normal">{{ dish.name }}</th>
                            <td class="px-4 py-2.5 text-right font-semibold whitespace-nowrap">
                                {{ oneDecimal.format(dish.average) }}
                                <span aria-hidden="true" class="text-link">★</span>
                            </td>
                            <td class="py-2.5 pl-4 text-right">{{ number(dish.count) }}</td>
                        </tr>
                    </tbody>
                </table>
                <template v-if="comments.length">
                    <h3 class="font-semibold">{{ t('Comments') }}</h3>
                    <ul
                        class="flex max-h-[480px] max-w-[640px] flex-col gap-4 overflow-y-auto"
                        tabindex="0"
                        :aria-label="t('Comments')"
                    >
                        <li v-for="(item, index) in comments" :key="`${item.dish}-${index}`">
                            <p class="flex flex-wrap gap-x-3 text-[15px] text-ink-soft">
                                <span>{{ item.dish }}</span><Stars :rating="item.rating" />
                            </p>
                            <p class="break-words">{{ item.comment }}</p>
                        </li>
                    </ul>
                </template>
            </section>
        </template>
        <section class="flex flex-col gap-3 rounded-xl border border-line bg-surface p-5">
            <h2 class="text-lg font-bold">{{ t('Export to spreadsheet') }}</h2>
            <p class="text-ink-soft">
                {{
                    t(
                        'CSV files for the period above, for Excel or Google Sheets. They contain customer names: share with care.',
                    )
                }}
            </p>
            <div class="flex flex-wrap gap-3">
                <a
                    v-for="file in files"
                    :key="file.path"
                    :href="`${base}/${file.path}?de=${props.from}&ate=${props.to}`"
                    download
                    class="flex min-h-11 items-center rounded-[10px] border border-line-strong bg-surface px-4 font-semibold hover:bg-ground"
                >
                    {{ file.label }}
                </a>
            </div>
        </section>
        <p class="text-[15px] text-ink-soft">
            {{
                t(
                    'Meals count on the day they are served and already exclude cancelled ones. Meals not collected are those no one marked as served by the end of the day. Credits count on the day they were added.',
                )
            }}
        </p>
    </AppLayout>
</template>
