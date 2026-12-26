<script setup lang="ts">
import { Link, router, useForm, usePoll } from '@inertiajs/vue3'
import { ref } from 'vue'

import PrimaryButton from '../../Components/PrimaryButton.vue'
import SecondaryButton from '../../Components/SecondaryButton.vue'
import TextField from '../../Components/TextField.vue'
import AppLayout from '../../Layouts/AppLayout.vue'
import { t, tc } from '../../lib/i18n'
import { brl } from '../../lib/money'
import type { MealKey } from '../../types'

interface DayReservation {
    id: number
    time: string
    customer: string
    registration: string | null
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
        router.get('/admin/reservations', { date })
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
        `/admin/reservations/${item.id}/${served ? 'serving' : 'serving-reversal'}`,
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
        url: `/admin/reservations/${item.id}/cancellation`,
        data: {},
        title: t('Cancel the reservation of :name?', { name: item.customer }),
        detail: `${t(':meal at :time', { meal: meal.name, time: item.time })}: ${item.items}`,
        refund: item.refund,
    })
const askMeal = (meal: DayMeal) =>
    ask({
        url: '/admin/reservations/cancellations',
        data: { date: props.date, meal: meal.key },
        title: meal.served
            ? t('Cancel the remaining reservations: :meal?', { meal: meal.name.toLowerCase() })
            : t('Cancel all reservations: :meal?', { meal: meal.name.toLowerCase() }),
        detail: `${meal.served ? tc(':count reservation on :date, not counting those already served.|:count reservations on :date, not counting those already served.', pending(meal).length, { date: props.dateLabel }) : tc(':count reservation on :date.|:count reservations on :date.', pending(meal).length, { date: props.dateLabel })} ${t('Then close the day or remove the dishes in Menu to prevent new reservations.')}`,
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
    <AppLayout :title="t('Reservations of the day')">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 class="text-lg font-bold first-letter:uppercase">{{ dateLabel }}</h2>
            <div class="flex flex-wrap items-end gap-x-6 gap-y-3">
                <label v-if="canServe" class="flex min-h-[52px] cursor-pointer items-center gap-2.5 font-semibold"
                    ><input v-model="onlyPending" type="checkbox" class="size-5 accent-leaf" />{{
                        t('Only those not served yet')
                    }}</label
                >
                <TextField :model-value="date" :label="t('Day')" type="date" @change="open" />
            </div>
        </div>
        <p
            v-if="$page.props.errors.reservation"
            role="alert"
            class="rounded-xl border border-danger bg-surface px-4 py-3 font-semibold text-danger"
        >
            {{ $page.props.errors.reservation }}
        </p>
        <section v-for="meal in meals" :key="meal.key" class="flex flex-col gap-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-[22px] font-bold">
                    {{ meal.name }}
                    <span class="text-base font-normal text-ink-soft"
                        >{{ tc(':count meal|:count meals', meal.total)
                        }}<template v-if="canServe && meal.total"
                            >, {{ tc(':count served|:count served', meal.served) }}</template
                        ></span
                    >
                </h2>
                <div class="flex flex-wrap gap-3">
                    <Link
                        v-if="meal.total"
                        :href="`/admin/reservations/${date}/${meal.key}/kitchen-sheet`"
                        :aria-label="t('Kitchen sheet: :meal', { meal: meal.name.toLowerCase() })"
                        class="flex min-h-11 items-center rounded-[10px] border border-line-strong bg-surface px-4 font-semibold hover:bg-ground"
                        >{{ t('Kitchen sheet') }}</Link
                    >
                    <SecondaryButton v-if="canCancel && pending(meal).length" @click="askMeal(meal)">{{
                        meal.served ? t('Cancel the remaining ones') : t('Cancel all')
                    }}</SecondaryButton>
                </div>
            </div>
            <p v-if="!meal.total" class="rounded-xl border border-line bg-surface p-6">{{ t('No reservations.') }}</p>
            <template v-else>
                <ul class="flex flex-wrap gap-2">
                    <li v-for="dish in meal.dishes" :key="dish.name" class="rounded-xl bg-leaf-soft px-4 py-2.5">
                        <strong>{{ dish.quantity }}×</strong> {{ dish.name }}
                    </li>
                </ul>
                <p v-if="!visible(meal).length" class="rounded-xl border border-line bg-surface p-6">
                    {{ t('All reservations have been served.') }}
                </p>
                <div v-else class="relative overflow-x-auto rounded-xl border border-line bg-surface">
                    <table class="w-full min-w-[760px] text-left">
                        <thead class="border-b border-line text-sm text-ink-soft">
                            <tr>
                                <th scope="col" class="px-5 py-3 font-semibold">{{ t('Customer') }}</th>
                                <th v-if="canServe" scope="col" class="px-5 py-3 font-semibold">{{ t('Serving') }}</th>
                                <th scope="col" class="px-5 py-3 font-semibold">{{ t('Dishes') }}</th>
                                <th scope="col" class="px-5 py-3 font-semibold">{{ t('Allergies or notes') }}</th>
                                <th v-if="canCancel" scope="col" class="px-5 py-3">
                                    <span class="sr-only">{{ t('Actions') }}</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="item in visible(meal)" :key="item.id" class="border-b border-line last:border-0">
                                <td class="px-5 py-3 max-sm:max-w-[150px]">
                                    <div class="font-semibold">{{ item.customer }}</div>
                                    <div v-if="item.registration" class="text-[15px]">
                                        {{ t('Registration number: :number', { number: item.registration }) }}
                                    </div>
                                    <div class="text-ink-soft">{{ item.time }}</div>
                                </td>
                                <td v-if="canServe" class="px-5 py-1.5 whitespace-nowrap">
                                    <template v-if="item.served">
                                        <span class="font-semibold text-link">{{
                                            t('Served :time', { time: item.served })
                                        }}</span>
                                        <button
                                            type="button"
                                            :disabled="busy === item.id"
                                            :aria-label="t('Undo serving for :name', { name: item.customer })"
                                            class="min-h-11 text-[15px] text-ink-soft underline max-sm:block sm:ml-2"
                                            @click="serve(item, false)"
                                        >
                                            {{ t('Undo') }}
                                        </button>
                                    </template>
                                    <button
                                        v-else
                                        type="button"
                                        :disabled="busy === item.id"
                                        :aria-label="
                                            t('Mark the reservation of :name as served', { name: item.customer })
                                        "
                                        class="min-h-11 rounded-[10px] bg-leaf px-5 font-bold text-white disabled:opacity-60"
                                        @click="serve(item, true)"
                                    >
                                        {{ t('Serve') }}
                                    </button>
                                </td>
                                <td class="px-5 py-3">{{ item.items }}</td>
                                <td class="px-5 py-3 font-semibold">{{ item.notes }}</td>
                                <td v-if="canCancel" class="px-5 py-1.5 text-right">
                                    <SecondaryButton
                                        v-if="!item.served"
                                        :aria-label="t('Cancel the reservation of :name', { name: item.customer })"
                                        @click="askOne(meal, item)"
                                        >{{ t('Cancel') }}</SecondaryButton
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
            class="m-auto w-[min(480px,calc(100%-32px))] rounded-2xl bg-surface p-6 text-ink backdrop:bg-black/50"
        >
            <form v-if="target" class="flex flex-col gap-4" @submit.prevent="submit">
                <h2 id="cancel-title" class="text-[22px] leading-tight font-bold">{{ target.title }}</h2>
                <p class="text-ink-soft">{{ target.detail }}</p>
                <TextField
                    v-model="form.reason"
                    :label="t('Reason (the customer will see it)')"
                    required
                    maxlength="255"
                    autofocus
                    :error="form.errors.reason"
                />
                <p>
                    <strong>{{ brl(target.refund ?? 0) }}</strong>
                    {{
                        target.data.meal
                            ? t("goes back to the customers' balances, with an email notice.")
                            : t("goes back to the customer's balance, with an email notice.")
                    }}
                </p>
                <div class="flex flex-wrap justify-end gap-3">
                    <SecondaryButton class="min-h-[54px]" @click="dialog?.close()">{{ t('Back') }}</SecondaryButton>
                    <PrimaryButton :disabled="form.processing">{{ t('Confirm cancellation') }}</PrimaryButton>
                </div>
            </form>
        </dialog>
    </AppLayout>
</template>
