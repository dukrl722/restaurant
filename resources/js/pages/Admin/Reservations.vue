<script setup lang="ts">
import { Link, router, useForm, usePoll } from '@inertiajs/vue3'
import { ref } from 'vue'

import PrimaryButton from '../../Components/PrimaryButton.vue'
import SecondaryButton from '../../Components/SecondaryButton.vue'
import TextField from '../../Components/TextField.vue'
import AppLayout from '../../Layouts/AppLayout.vue'
import { brl } from '../../lib/money'
import type { MealKey } from '../../types'

interface DayReservation {
    id: number
    time: string
    customer: string
    items: string
    notes: string | null
    refund: number | null
    served: string | null
}

interface DayMeal {
    key: MealKey
    name: string
    total: number
    served: number
    refund: number | null
    dishes: { name: string; quantity: number }[]
    reservations: DayReservation[]
}

interface Cancellation {
    url: string
    data: { date?: string; meal?: MealKey }
    title: string
    detail: string
    refund: number | null
}

const props = defineProps<{
    date: string
    dateLabel: string
    canCancel: boolean
    canServe: boolean
    meals: DayMeal[]
}>()

const open = (event: Event) => {
    const date = (event.target as HTMLInputElement).value
    if (date) {
        router.get('/administracao/reservas', { data: date })
    }
}

usePoll(30000, { only: ['meals'] })

const onlyPending = ref(false)
const visible = (meal: DayMeal) =>
    onlyPending.value && props.canServe ? meal.reservations.filter((item) => !item.served) : meal.reservations
const pending = (meal: DayMeal) => meal.reservations.filter((item) => !item.served)

const busy = ref<number | null>(null)
const serve = (item: DayReservation, served: boolean) =>
    router.post(
        `/administracao/reservas/${item.id}/${served ? 'entrega' : 'entrega-desfeita'}`,
        {},
        {
            preserveScroll: true,
            preserveState: true,
            onStart: () => (busy.value = item.id),
            onFinish: () => (busy.value = null),
        },
    )

const dialog = ref<HTMLDialogElement | null>(null)
const target = ref<Cancellation | null>(null)
const form = useForm({ reason: '' })
const ask = (next: Cancellation) => {
    form.reset()
    form.clearErrors()
    target.value = next
    dialog.value?.showModal()
}
const askOne = (meal: DayMeal, item: DayReservation) =>
    ask({
        url: `/administracao/reservas/${item.id}/cancelamento`,
        data: {},
        title: `Cancelar a reserva de ${item.customer}?`,
        detail: `${meal.name} às ${item.time}: ${item.items}`,
        refund: item.refund,
    })
const askMeal = (meal: DayMeal) =>
    ask({
        url: '/administracao/reservas/cancelamentos',
        data: { date: props.date, meal: meal.key },
        title: `Cancelar ${meal.served ? 'as reservas restantes' : 'todas as reservas'}: ${meal.name.toLowerCase()}?`,
        detail: `${pending(meal).length} ${pending(meal).length === 1 ? 'reserva' : 'reservas'} de ${props.dateLabel}${meal.served ? ', sem contar as já servidas' : ''}. Depois, feche o dia ou remova os pratos em Cardápio para impedir novas reservas.`,
        refund: meal.refund,
    })
const submit = () => {
    if (!target.value) {
        return
    }
    const { url, data } = target.value
    form.transform((values) => ({ ...values, ...data })).post(url, { preserveScroll: true, preserveState: 'errors' })
}
</script>

<template>
    <AppLayout title="Reservas do dia">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 class="text-lg font-bold first-letter:uppercase">{{ dateLabel }}</h2>
            <div class="flex flex-wrap items-end gap-x-6 gap-y-3">
                <label v-if="canServe" class="flex min-h-[52px] cursor-pointer items-center gap-2.5 font-semibold"
                    ><input v-model="onlyPending" type="checkbox" class="size-5 accent-leaf" />Só as que faltam
                    servir</label
                >
                <TextField :model-value="date" label="Dia" type="date" @change="open" />
            </div>
        </div>
        <p
            v-if="$page.props.errors.reservation"
            role="alert"
            class="rounded-xl border border-danger bg-white px-4 py-3 font-semibold text-danger"
        >
            {{ $page.props.errors.reservation }}
        </p>
        <section v-for="meal in meals" :key="meal.key" class="flex flex-col gap-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-[22px] font-bold">
                    {{ meal.name }}
                    <span class="text-base font-normal text-ink-soft"
                        >{{ meal.total }} {{ meal.total === 1 ? 'refeição' : 'refeições'
                        }}<template v-if="canServe && meal.total"
                            >, {{ meal.served }} {{ meal.served === 1 ? 'servida' : 'servidas' }}</template
                        ></span
                    >
                </h2>
                <div class="flex flex-wrap gap-3">
                    <Link
                        v-if="meal.total"
                        :href="`/administracao/reservas/${date}/${meal.key}/cozinha`"
                        :aria-label="`Lista da cozinha: ${meal.name.toLowerCase()}`"
                        class="flex min-h-11 items-center rounded-[10px] border border-line-strong bg-white px-4 font-semibold hover:bg-ground"
                        >Lista da cozinha</Link
                    >
                    <SecondaryButton v-if="canCancel && pending(meal).length" @click="askMeal(meal)">{{
                        meal.served ? 'Cancelar as restantes' : 'Cancelar todas'
                    }}</SecondaryButton>
                </div>
            </div>
            <p v-if="!meal.total" class="rounded-xl border border-line bg-white p-6">Nenhuma reserva.</p>
            <template v-else>
                <ul class="flex flex-wrap gap-2">
                    <li v-for="dish in meal.dishes" :key="dish.name" class="rounded-xl bg-leaf-soft px-4 py-2.5">
                        <strong>{{ dish.quantity }}×</strong> {{ dish.name }}
                    </li>
                </ul>
                <p v-if="!visible(meal).length" class="rounded-xl border border-line bg-white p-6">
                    Todas as reservas foram servidas.
                </p>
                <div v-else class="relative overflow-x-auto rounded-xl border border-line bg-white">
                    <table class="w-full min-w-[760px] text-left">
                        <thead class="border-b border-line text-sm text-ink-soft">
                            <tr>
                                <th scope="col" class="px-5 py-3 font-semibold">Cliente</th>
                                <th v-if="canServe" scope="col" class="px-5 py-3 font-semibold">Entrega</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Pratos</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Alergias ou observações</th>
                                <th v-if="canCancel" scope="col" class="px-5 py-3">
                                    <span class="sr-only">Ações</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="item in visible(meal)" :key="item.id" class="border-b border-line last:border-0">
                                <td class="px-5 py-3 max-sm:max-w-[150px]">
                                    <div class="font-semibold">{{ item.customer }}</div>
                                    <div class="text-ink-soft">{{ item.time }}</div>
                                </td>
                                <td v-if="canServe" class="px-5 py-1.5 whitespace-nowrap">
                                    <template v-if="item.served">
                                        <span class="font-semibold text-leaf">Servida {{ item.served }}</span>
                                        <button
                                            type="button"
                                            :disabled="busy === item.id"
                                            :aria-label="`Desfazer entrega de ${item.customer}`"
                                            class="min-h-11 text-[15px] text-ink-soft underline max-sm:block sm:ml-2"
                                            @click="serve(item, false)"
                                        >
                                            Desfazer
                                        </button>
                                    </template>
                                    <button
                                        v-else
                                        type="button"
                                        :disabled="busy === item.id"
                                        :aria-label="`Marcar reserva de ${item.customer} como servida`"
                                        class="min-h-11 rounded-[10px] bg-leaf px-5 font-bold text-white disabled:opacity-60"
                                        @click="serve(item, true)"
                                    >
                                        Servir
                                    </button>
                                </td>
                                <td class="px-5 py-3">{{ item.items }}</td>
                                <td class="px-5 py-3 font-semibold">{{ item.notes }}</td>
                                <td v-if="canCancel" class="px-5 py-1.5 text-right">
                                    <SecondaryButton
                                        v-if="!item.served"
                                        :aria-label="`Cancelar reserva de ${item.customer}`"
                                        @click="askOne(meal, item)"
                                        >Cancelar</SecondaryButton
                                    >
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </template>
        </section>

        <dialog
            ref="dialog"
            aria-labelledby="cancel-title"
            class="m-auto w-[min(480px,calc(100%-32px))] rounded-2xl p-6 text-ink backdrop:bg-black/50"
        >
            <form v-if="target" class="flex flex-col gap-4" @submit.prevent="submit">
                <h2 id="cancel-title" class="text-[22px] leading-tight font-bold">{{ target.title }}</h2>
                <p class="text-ink-soft">{{ target.detail }}</p>
                <TextField
                    v-model="form.reason"
                    label="Motivo (o cliente vai ver)"
                    required
                    maxlength="255"
                    autofocus
                    :error="form.errors.reason"
                />
                <p>
                    <strong>{{ brl(target.refund ?? 0) }}</strong>
                    {{ target.data.meal ? 'voltam para o saldo dos clientes' : 'voltam para o saldo do cliente' }}, com
                    aviso por e-mail.
                </p>
                <div class="flex flex-wrap justify-end gap-3">
                    <SecondaryButton class="min-h-[54px]" @click="dialog?.close()">Voltar</SecondaryButton>
                    <PrimaryButton :disabled="form.processing">Confirmar cancelamento</PrimaryButton>
                </div>
            </form>
        </dialog>
    </AppLayout>
</template>
