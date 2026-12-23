<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3'
import { nextTick, ref } from 'vue'

import SecondaryButton from '../../Components/SecondaryButton.vue'

defineProps<{
    date: string
    title: string
    printedAt: string
    warning: string | null
    times: { time: string; total: number }[]
    total: number
    dishes: { name: string; quantities: number[]; total: number }[]
    notes: { id: number; time: string; customer: string; items: string; notes: string }[]
}>()

const loading = ref(false)
const refreshAndPrint = () =>
    router.reload({
        onStart: () => (loading.value = true),
        onFinish: () => (loading.value = false),
        onSuccess: async () => {
            await nextTick()
            globalThis.print()
        },
    })
</script>

<template>
    <Head :title="`Cozinha: ${title}`" />
    <main class="mx-auto flex min-h-screen max-w-[1000px] flex-col gap-6 bg-white px-6 py-8 print:max-w-none print:p-0">
        <div class="flex flex-wrap gap-3 print:hidden">
            <SecondaryButton :disabled="loading" @click="refreshAndPrint">Imprimir</SecondaryButton>
            <Link
                :href="`/administracao/reservas?data=${date}`"
                class="flex min-h-11 items-center px-2 font-semibold text-leaf"
                >Voltar para as reservas</Link
            >
        </div>

        <header class="flex flex-col gap-1">
            <h1 class="font-display text-3xl leading-tight font-bold">{{ title }}</h1>
            <p class="text-lg">
                <strong>{{ total }} {{ total === 1 ? 'refeição' : 'refeições' }}</strong>. Atualizado em
                {{ printedAt }}.
            </p>
            <p v-if="warning" class="text-lg">{{ warning }}</p>
        </header>

        <p v-if="!total" class="text-xl">Nenhuma reserva para esta refeição.</p>
        <template v-else>
            <div class="relative overflow-x-auto print:overflow-visible">
                <table
                    class="w-full border-collapse text-left tabular-nums"
                    :class="times.length > 7 ? 'text-base' : 'text-xl'"
                >
                    <thead>
                        <tr class="border-b-2 border-ink">
                            <th scope="col" class="py-2 pr-3 font-bold">Prato</th>
                            <th
                                v-for="item in times"
                                :key="item.time"
                                scope="col"
                                class="px-2 py-2 text-right font-bold"
                            >
                                {{ item.time }}
                            </th>
                            <th scope="col" class="py-2 pl-3 text-right font-bold">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="dish in dishes"
                            :key="dish.name"
                            class="break-inside-avoid border-b border-line-strong"
                        >
                            <th scope="row" class="py-2.5 pr-3 font-semibold">{{ dish.name }}</th>
                            <td
                                v-for="(quantity, index) in dish.quantities"
                                :key="times[index].time"
                                class="px-2 py-2.5 text-right"
                            >
                                {{ quantity || '–' }}
                            </td>
                            <td class="py-2.5 pl-3 text-right font-bold">{{ dish.total }}</td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr class="font-bold">
                            <th scope="row" class="py-2.5 pr-3">Total</th>
                            <td v-for="item in times" :key="item.time" class="px-2 py-2.5 text-right">
                                {{ item.total }}
                            </td>
                            <td class="py-2.5 pl-3 text-right">{{ total }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <section class="flex flex-col gap-2">
                <h2 class="text-2xl font-bold">Atenção: alergias e observações</h2>
                <p v-if="!notes.length" class="text-lg">Nenhuma observação.</p>
                <ul v-else>
                    <li
                        v-for="item in notes"
                        :key="item.id"
                        class="break-inside-avoid border-b border-line-strong py-2.5 text-lg"
                    >
                        <p><strong>{{ item.time }}, {{ item.customer }}</strong>: {{ item.items }}</p>
                        <p class="text-xl font-bold break-words">{{ item.notes }}</p>
                    </li>
                </ul>
            </section>
        </template>
    </main>
</template>
