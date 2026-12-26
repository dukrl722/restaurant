<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3'
import { computed, reactive, ref } from 'vue'

import ReservationConfirmation from '../Components/ReservationConfirmation.vue'
import ReservationTabs from '../Components/ReservationTabs.vue'
import AppLayout from '../Layouts/AppLayout.vue'
import { useUser } from '../lib/auth'
import { t, tc } from '../lib/i18n'
import { brl } from '../lib/money'
import type { Dish, MealKey, MealOption } from '../types'

interface Day {
    date: string
    label: string
    meals: MealOption[]
}

const props = defineProps<{ days: Day[] }>()

const page = usePage()
const user = useUser()
const balance = computed(() => user.value.balance)
const mealKey = ref<MealKey>('lunch')
const mealNames = computed(() => (props.days[0]?.meals ?? []).map(({ key, name }) => ({ key, name })))

const dishes = reactive<Record<string, number | null>>({})
const times = reactive<Record<string, string>>({})
const preferred = reactive<Partial<Record<MealKey, string>>>({})
const keyOf = (day: Day, meal: MealOption) => `${day.date} ${meal.key}`

const freeSlots = (meal: MealOption) => meal.slots.filter((slot) => slot.left > 0)
const dishOf = (day: Day, meal: MealOption) => meal.dishes.find((dish) => dish.id === dishes[keyOf(day, meal)])
const timeOf = (day: Day, meal: MealOption) => {
    const free = freeSlots(meal).map((slot) => slot.time)
    return (
        [times[keyOf(day, meal)], preferred[meal.key]].find((time) => time !== undefined && free.includes(time)) ??
        free[0]
    )
}
const unavailable = (meal: MealOption) => {
    if (meal.reserved) {
        return t('You already have a reservation.')
    }
    if (!meal.dishes.length) {
        return t('No published menu.')
    }
    if (!meal.slots.length) {
        return t('The times have already passed.')
    }
    if (!freeSlots(meal).length) {
        return t('There are no seats left.')
    }
    return null
}

const rows = computed(() =>
    props.days.flatMap((day) => day.meals.filter((meal) => meal.key === mealKey.value).map((meal) => ({ day, meal }))),
)
const toggle = (day: Day, meal: MealOption, dish: Dish) => {
    const key = keyOf(day, meal)
    delete failed.value[key]
    dishes[key] = dishes[key] === dish.id ? null : dish.id
}
const setTime = (day: Day, meal: MealOption, time: string) => {
    delete failed.value[keyOf(day, meal)]
    times[keyOf(day, meal)] = time
    preferred[meal.key] = time
}

const chosen = computed(() =>
    props.days.flatMap((day) =>
        day.meals.flatMap((meal) => {
            const dish = dishOf(day, meal)
            return dish && !unavailable(meal)
                ? [{ key: keyOf(day, meal), day, meal, dish, time: timeOf(day, meal) }]
                : []
        }),
    ),
)
const count = (key: MealKey) => chosen.value.filter((item) => item.meal.key === key).length
const total = computed(() => chosen.value.reduce((sum, item) => sum + item.meal.price, 0))
const missing = computed(() => total.value - balance.value)
const hasLate = computed(() => chosen.value.some((item) => item.meal.late))

const notes = ref('')
const sending = ref(false)
const confirmation = ref<InstanceType<typeof ReservationConfirmation> | null>(null)
const failed = ref<Record<string, string>>({})
const problems = ref<{ key: string; title: string; message: string }[]>([])
const generalError = computed(() => {
    const { reservation, balance: funds, notes: note } = page.props.errors
    return reservation ?? funds ?? note
})
const book = () => {
    const sent = chosen.value
    failed.value = {}
    problems.value = []
    router.post(
        '/reservations/week',
        {
            notes: notes.value,
            total: total.value,
            orders: sent.map((item) => ({
                date: item.day.date,
                meal: item.meal.key,
                time: item.time,
                dish_id: item.dish.id,
            })),
        },
        {
            preserveScroll: true,
            preserveState: 'errors',
            onStart: () => (sending.value = true),
            onFinish: () => (sending.value = false),
            onError: (errors) => {
                confirmation.value?.close()
                failed.value = Object.fromEntries(
                    sent.map((item, index) => [item.key, errors[`orders.${index}`]]).filter(([, message]) => message),
                )
                problems.value = sent
                    .filter((item) => failed.value[item.key])
                    .map((item) => ({
                        key: item.key,
                        title: `${item.day.label}, ${item.meal.name.toLowerCase()}`,
                        message: failed.value[item.key],
                    }))
            },
        },
    )
}
</script>

<template>
    <AppLayout :title="t('Reserve a meal')">
        <ReservationTabs />
        <p v-if="!days.length" class="rounded-xl border border-line bg-surface p-6">
            {{ t('There is no published menu for the next few days yet.') }}
        </p>
        <div v-else class="flex flex-col gap-8 lg:flex-row lg:items-start">
            <div class="flex min-w-0 flex-1 flex-col gap-5">
                <p class="text-ink-soft">
                    {{
                        t(
                            'Choose a dish on the days you want, for lunch, dinner or both. It is one meal at a time: for more people, use “One day”.',
                        )
                    }}
                </p>
                <div role="group" :aria-label="t('Meal')" class="flex gap-2">
                    <button
                        v-for="item in mealNames"
                        :key="item.key"
                        type="button"
                        :aria-pressed="item.key === mealKey"
                        class="min-h-11 rounded-[10px] border border-line bg-surface px-5 font-semibold aria-pressed:border-leaf-dark aria-pressed:bg-leaf-soft aria-pressed:text-leaf-strong"
                        @click="mealKey = item.key"
                    >
                        {{ item.name }}<template v-if="count(item.key)"> ({{ count(item.key) }})</template>
                    </button>
                </div>

                <section
                    v-for="{ day, meal } in rows"
                    :key="day.date"
                    :aria-label="day.label"
                    class="flex flex-col gap-3 rounded-xl border bg-surface p-4.5"
                    :class="failed[keyOf(day, meal)] ? 'border-danger' : 'border-line'"
                >
                    <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                        <h2 class="text-lg font-bold first-letter:uppercase">{{ day.label }}</h2>
                        <span v-if="unavailable(meal)" class="text-ink-soft">{{ unavailable(meal) }}</span>
                        <span v-else class="font-semibold">{{ brl(meal.price) }}</span>
                    </div>
                    <template v-if="!unavailable(meal)">
                        <p v-if="meal.late" class="text-[15px] text-ink-soft">
                            {{
                                meal.lateFee
                                    ? t('After the :deadline deadline, with a late fee of :fee. Cannot be cancelled.', {
                                          deadline: meal.deadline,
                                          fee: brl(meal.lateFee),
                                      })
                                    : t('After the :deadline deadline. Cannot be cancelled.', {
                                          deadline: meal.deadline,
                                      })
                            }}
                        </p>
                        <div class="grid gap-2 sm:grid-cols-2">
                            <button
                                v-for="dish in meal.dishes"
                                :key="dish.id"
                                type="button"
                                :aria-pressed="dishes[keyOf(day, meal)] === dish.id"
                                class="group flex min-h-[64px] flex-col justify-center rounded-xl border border-line px-4 py-2.5 text-left aria-pressed:border-leaf aria-pressed:bg-leaf aria-pressed:text-white"
                                @click="toggle(day, meal, dish)"
                            >
                                <span class="font-semibold">{{ dish.name }}</span>
                                <span
                                    v-if="dish.description"
                                    class="text-[15px] text-ink-soft group-aria-pressed:text-white"
                                    >{{ dish.description }}</span
                                >
                            </button>
                        </div>
                        <label v-if="dishOf(day, meal)" class="flex items-center gap-3 font-semibold">
                            {{ t('Time') }}
                            <select
                                :value="timeOf(day, meal)"
                                class="min-h-11 rounded-[10px] border border-line-strong bg-surface px-3 font-normal"
                                @change="setTime(day, meal, ($event.target as HTMLSelectElement).value)"
                            >
                                <option v-for="slot in freeSlots(meal)" :key="slot.time" :value="slot.time">
                                    {{ slot.time }} ({{ tc(':count seat|:count seats', slot.left) }})
                                </option>
                            </select>
                        </label>
                    </template>
                    <p v-if="failed[keyOf(day, meal)]" role="alert" class="font-semibold text-danger">
                        {{ failed[keyOf(day, meal)] }}
                    </p>
                </section>

                <div class="flex flex-col gap-2.5">
                    <label for="notes" class="text-lg font-bold"
                        >{{ t('Allergies or notes') }}
                        <span class="text-[15px] font-normal text-ink-soft">{{
                            t('(optional, applies to all days)')
                        }}</span></label
                    >
                    <textarea
                        id="notes"
                        v-model="notes"
                        rows="2"
                        maxlength="255"
                        :placeholder="t('E.g., lactose-free')"
                        class="w-full rounded-xl border border-line-strong bg-surface px-4 py-3"
                    />
                </div>
            </div>

            <section
                :aria-label="t('Summary')"
                class="flex flex-col gap-4 rounded-2xl bg-leaf-dark p-6 text-white lg:sticky lg:top-6 lg:w-[360px] lg:flex-none"
            >
                <h2 class="font-display text-2xl leading-tight font-bold">
                    {{ tc(':count meal|:count meals', chosen.length) }}
                </h2>
                <ul v-if="chosen.length" class="flex flex-col gap-2.5">
                    <li v-for="item in chosen" :key="item.key">
                        <div class="flex justify-between gap-3 font-semibold">
                            <span
                                ><span class="inline-block first-letter:uppercase">{{ item.day.label }}</span>,
                                {{ t(':meal at :time', { meal: item.meal.name.toLowerCase(), time: item.time }) }}</span
                            >
                            <span class="whitespace-nowrap tabular-nums">{{ brl(item.meal.price) }}</span>
                        </div>
                        <div class="text-[#cfe0d6]">{{ item.dish.name }}</div>
                        <div v-if="failed[item.key]" class="font-semibold text-[#ffd77a]">
                            {{ t('Needs adjustment') }}
                        </div>
                    </li>
                </ul>
                <div class="flex flex-col gap-1.5 border-t border-[#3f6955] pt-4 tabular-nums">
                    <div class="flex justify-between text-[#cfe0d6]">
                        <span>{{ t('Current balance') }}</span><span>{{ brl(balance) }}</span>
                    </div>
                    <div class="flex justify-between text-xl font-bold">
                        <span>{{ t('Total') }}</span><span>{{ brl(total) }}</span>
                    </div>
                    <div v-if="chosen.length && missing <= 0" class="flex justify-between text-[#cfe0d6]">
                        <span>{{ t('Balance after reserving') }}</span><span>{{ brl(-missing) }}</span>
                    </div>
                </div>
                <p v-if="hasLate" class="text-[#ffd77a]">
                    {{ t('There is a reservation after the deadline, which cannot be cancelled.') }}
                </p>
                <div
                    v-if="problems.length"
                    role="alert"
                    class="flex flex-col gap-2 rounded-xl bg-surface px-4 py-3 text-ink"
                >
                    <p class="font-semibold text-danger">{{ t('Nothing was reserved or charged.') }}</p>
                    <p v-for="problem in problems" :key="problem.key">
                        <strong class="inline-block first-letter:uppercase">{{ problem.title }}</strong>:
                        {{ problem.message }}
                    </p>
                    <p>{{ t('Adjust it and confirm again.') }}</p>
                </div>
                <p
                    v-else-if="generalError"
                    role="alert"
                    class="rounded-xl bg-surface px-4 py-3 font-semibold text-danger"
                >
                    {{ generalError }}
                </p>
                <p v-if="!chosen.length" aria-live="polite">{{ t('Choose at least one dish to reserve.') }}</p>
                <p v-else-if="missing > 0" aria-live="polite">
                    {{
                        t(
                            'Insufficient balance. You need :amount more. Remove a day or contact the administration to add credits.',
                            { amount: brl(missing) },
                        )
                    }}
                </p>
                <button
                    v-else
                    type="button"
                    :disabled="sending"
                    class="min-h-[52px] rounded-xl bg-sun text-[17px] font-bold text-on-sun disabled:opacity-60"
                    @click="confirmation?.open()"
                >
                    {{ tc('Confirm reservation|Confirm :count reservations', chosen.length) }}
                </button>
            </section>
        </div>

        <ReservationConfirmation
            ref="confirmation"
            :title="tc('Make this reservation?|Make these :count reservations?', chosen.length)"
            :confirm-label="t('Yes, reserve')"
            :amount-label="t('Charged to your balance now')"
            :amount="total"
            :balance-label="t('Balance after reserving')"
            :balance-after="-missing"
            :warning="hasLate ? t('There is a reservation after the deadline, which cannot be cancelled.') : null"
            :sending="sending"
            @confirm="book"
        >
            <ul class="flex flex-col gap-2.5">
                <li v-for="item in chosen" :key="item.key">
                    <p class="font-semibold">
                        <span class="inline-block first-letter:uppercase">{{ item.day.label }}</span>,
                        {{ t(':meal at :time', { meal: item.meal.name.toLowerCase(), time: item.time }) }}
                    </p>
                    <p>{{ item.dish.name }}</p>
                </li>
            </ul>
            <p v-if="notes.trim()" class="break-words text-ink-soft">
                {{ t('Notes: :notes', { notes: notes.trim() }) }}
            </p>
        </ReservationConfirmation>
    </AppLayout>
</template>
