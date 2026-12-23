<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3'
import { computed, ref } from 'vue'

import MealsChart from '../../Components/MealsChart.vue'
import SecondaryButton from '../../Components/SecondaryButton.vue'
import Stars from '../../Components/Stars.vue'
import TextField from '../../Components/TextField.vue'
import AppLayout from '../../Layouts/AppLayout.vue'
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
    { path: 'vendas.csv', label: 'Baixar vendas' },
    { path: 'saldo.csv', label: 'Baixar movimentos de saldo' },
]
const from = ref(props.from)
const to = ref(props.to)
const apply = () =>
    router.get(base, { de: from.value, ate: to.value }, { preserveScroll: true, preserveState: 'errors' })

const plural = (count: number, one: string, many: string) => `${number(count)} ${count === 1 ? one : many}`
const tiles = computed(() => {
    const t = props.totals
    return [
        {
            label: 'Refeições vendidas',
            value: number(t.meals),
            note: `${plural(t.notCollected, 'não retirada', 'não retiradas')}, ${plural(t.cancelled, 'cancelada', 'canceladas')}`,
        },
        {
            label: 'Valor das refeições',
            value: brl(t.revenue),
            note: t.lateFees ? `Inclui ${brl(t.lateFees)} de acréscimo fora do prazo` : 'Sem acréscimos fora do prazo',
        },
        {
            label: 'Créditos adicionados',
            value: brl(t.credits),
            note:
                plural(t.creditEntries, 'lançamento', 'lançamentos') +
                (t.withdrawn ? `, ${brl(t.withdrawn)} retirados` : ''),
        },
        { label: 'Saldo dos clientes hoje', value: brl(t.openBalance), note: 'Créditos ainda não usados' },
    ]
})
const oneDecimal = new Intl.NumberFormat('pt-BR', { minimumFractionDigits: 1, maximumFractionDigits: 1 })
const filled = computed(() => props.series.filter((item) => item.lunch + item.dinner > 0))
</script>

<template>
    <AppLayout title="Relatórios">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <nav aria-label="Período" class="flex flex-wrap gap-2">
                <Link
                    v-for="preset in presets"
                    :key="preset.label"
                    :href="`${base}?de=${preset.from}&ate=${preset.to}`"
                    :aria-current="preset.from === props.from && preset.to === props.to ? 'true' : undefined"
                    class="flex min-h-11 items-center rounded-[10px] border border-line bg-white px-4 font-semibold aria-[current=true]:border-leaf aria-[current=true]:bg-leaf aria-[current=true]:text-white"
                >
                    {{ preset.label }}
                </Link>
            </nav>
            <form class="flex flex-wrap items-start gap-3" @submit.prevent="apply">
                <TextField v-model="from" label="De" type="date" required :error="$page.props.errors.de" />
                <TextField v-model="to" label="Até" type="date" required :error="$page.props.errors.ate" />
                <SecondaryButton type="submit" class="mt-8 min-h-[52px]">Ver período</SecondaryButton>
            </form>
        </div>

        <dl class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div
                v-for="tile in tiles"
                :key="tile.label"
                class="flex flex-col gap-1 rounded-xl border border-line bg-white p-5"
            >
                <dt class="text-ink-soft">{{ tile.label }}</dt>
                <dd class="text-[28px] leading-tight font-semibold">{{ tile.value }}</dd>
                <dd class="text-[15px] text-ink-soft">{{ tile.note }}</dd>
            </div>
        </dl>

        <p v-if="!totals.meals" class="rounded-xl border border-line bg-white p-6">
            Nenhuma refeição vendida neste período.
        </p>
        <template v-else>
            <section class="flex flex-col gap-4 rounded-xl border border-line bg-white p-5">
                <h2 class="text-lg font-bold">Refeições por {{ grouping === 'day' ? 'dia' : 'mês' }}</h2>
                <MealsChart :series="series" />
                <details>
                    <summary class="flex min-h-11 cursor-pointer items-center font-semibold text-leaf">
                        Ver em tabela
                    </summary>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[480px] text-left tabular-nums">
                            <thead class="border-b border-line text-sm text-ink-soft">
                                <tr>
                                    <th scope="col" class="py-2.5 pr-4 font-semibold">
                                        {{ grouping === 'day' ? 'Dia' : 'Mês' }}
                                    </th>
                                    <th scope="col" class="px-4 py-2.5 text-right font-semibold">Almoço</th>
                                    <th scope="col" class="px-4 py-2.5 text-right font-semibold">Janta</th>
                                    <th scope="col" class="px-4 py-2.5 text-right font-semibold">Total</th>
                                    <th scope="col" class="py-2.5 pl-4 text-right font-semibold">Valor</th>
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

            <section class="flex flex-col gap-4 rounded-xl border border-line bg-white p-5">
                <h2 class="text-lg font-bold">Pratos mais pedidos</h2>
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

            <section class="flex flex-col gap-4 rounded-xl border border-line bg-white p-5">
                <h2 class="text-lg font-bold">Avaliação dos pratos</h2>
                <p v-if="!ratings.length" class="text-ink-soft">Nenhuma avaliação neste período.</p>
                <table v-else class="w-full max-w-[640px] text-left tabular-nums">
                    <thead class="border-b border-line text-sm text-ink-soft">
                        <tr>
                            <th scope="col" class="py-2.5 pr-4 font-semibold">Prato</th>
                            <th scope="col" class="px-4 py-2.5 text-right font-semibold">Nota média</th>
                            <th scope="col" class="py-2.5 pl-4 text-right font-semibold">Avaliações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="dish in ratings" :key="dish.name" class="border-b border-line last:border-0">
                            <th scope="row" class="py-2.5 pr-4 font-normal">{{ dish.name }}</th>
                            <td class="px-4 py-2.5 text-right font-semibold whitespace-nowrap">
                                {{ oneDecimal.format(dish.average) }}
                                <span aria-hidden="true" class="text-leaf">★</span>
                            </td>
                            <td class="py-2.5 pl-4 text-right">{{ number(dish.count) }}</td>
                        </tr>
                    </tbody>
                </table>
                <template v-if="comments.length">
                    <h3 class="font-semibold">Comentários</h3>
                    <ul
                        class="flex max-h-[480px] max-w-[640px] flex-col gap-4 overflow-y-auto"
                        tabindex="0"
                        aria-label="Comentários"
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
        <section class="flex flex-col gap-3 rounded-xl border border-line bg-white p-5">
            <h2 class="text-lg font-bold">Exportar para planilha</h2>
            <p class="text-ink-soft">
                Arquivos CSV do período acima, para Excel ou Google Planilhas. Contêm nomes de clientes: compartilhe com
                cuidado.
            </p>
            <div class="flex flex-wrap gap-3">
                <a
                    v-for="file in files"
                    :key="file.path"
                    :href="`${base}/${file.path}?de=${props.from}&ate=${props.to}`"
                    download
                    class="flex min-h-11 items-center rounded-[10px] border border-line-strong bg-white px-4 font-semibold hover:bg-ground"
                >
                    {{ file.label }}
                </a>
            </div>
        </section>
        <p class="text-[15px] text-ink-soft">
            As refeições contam no dia em que são servidas e já descontam as canceladas. As não retiradas são as que
            ninguém marcou como servidas até o fim do dia. Os créditos contam no dia em que foram lançados.
        </p>
    </AppLayout>
</template>
