<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3'
import { computed, reactive, ref } from 'vue'

import DishPicker from '../Components/DishPicker.vue'
import ReservationConfirmation from '../Components/ReservationConfirmation.vue'
import ReservationTabs from '../Components/ReservationTabs.vue'
import TimePicker from '../Components/TimePicker.vue'
import AppLayout from '../Layouts/AppLayout.vue'
import { useUser } from '../lib/auth'
import { t, tc } from '../lib/i18n'
import { brl } from '../lib/money'
import type { Dish, MealKey, MealOption } from '../types'

interface Upcoming {
    id: number
    title: string
    detail: string
    total: number
    canCancel: boolean
}

const props = defineProps<{
    maxMeals: number
    date: string | null
    days: { date: string; week: string; number: string; label: string; closed: boolean; tag: string }[]
    meals: MealOption[]
    upcoming: Upcoming[]
}>()

const page = usePage()
const user = useUser()
const balance = computed(() => user.value.balance)
const error = computed(() => page.props.errors.reservation ?? page.props.errors.balance ?? page.props.errors.notes)

const usable = (option: MealOption) => option.dishes.length > 0 && option.slots.some((slot) => slot.left > 0)
const mealKey = ref<MealKey | undefined>(
    (props.meals.find((item) => usable(item) && !item.reserved) ?? props.meals[0])?.key,
)
const meal = computed(() => props.meals.find((item) => item.key === mealKey.value))
const day = computed(() => props.days.find((item) => item.date === props.date))

const counts = reactive<Record<number, number>>({})
const picked = computed(() =>
    (meal.value?.dishes ?? [])
        .filter((dish) => counts[dish.id] > 0)
        .map((dish) => ({ ...dish, quantity: counts[dish.id] })),
)
const quantity = computed(() => picked.value.reduce((sum, dish) => sum + dish.quantity, 0))
const change = (dish: Dish, by: number) => (counts[dish.id] = (counts[dish.id] ?? 0) + by)

const chosenTime = ref<string | null>(null)
const slot = computed(() => {
    const free = (meal.value?.slots ?? []).filter((item) => item.left > 0)
    return free.find((item) => item.time === chosenTime.value) ?? free[0]
})

const total = computed(() => (meal.value?.price ?? 0) * quantity.value)
const missing = computed(() => total.value - balance.value)
const blocker = computed(() => {
    if (!meal.value) {
        return null
    }
    if (meal.value.reserved) {
        return t('You already have a reservation for this meal. See it in Upcoming reservations.')
    }
    if (!meal.value.dishes.length) {
        return t('The menu for this meal has not been published yet.')
    }
    if (!meal.value.slots.length) {
        return t('The times for this meal have already passed.')
    }
    if (!slot.value) {
        return t('There are no seats left for this meal.')
    }
    if (!quantity.value) {
        return t('Choose at least one dish to reserve.')
    }
    if (quantity.value > slot.value.left) {
        return tc(
            'There is only :count seat left at :time. Choose another time.|There are only :count seats left at :time. Choose another time.',
            slot.value.left,
            { time: slot.value.time },
        )
    }
    if (missing.value > 0) {
        return t('Insufficient balance. You need :amount more. To add credits, contact the administration.', {
            amount: brl(missing.value),
        })
    }
    return null
})

const notes = ref('')
const sending = ref(false)
const confirmation = ref<InstanceType<typeof ReservationConfirmation> | null>(null)
const options = {
    preserveScroll: true,
    preserveState: 'errors' as const,
    onStart: () => (sending.value = true),
    onFinish: () => (sending.value = false),
}
const book = () => {
    if (!meal.value || !slot.value) {
        return
    }
    router.post(
        '/reservations',
        {
            date: props.date,
            meal: meal.value.key,
            time: slot.value.time,
            notes: notes.value,
            total: total.value,
            items: picked.value.map((dish) => ({ dish_id: dish.id, quantity: dish.quantity })),
        },
        { ...options, onError: () => confirmation.value?.close() },
    )
}
const cancellation = ref<InstanceType<typeof ReservationConfirmation> | null>(null)
const target = ref<Upcoming | null>(null)
const askCancellation = (item: Upcoming) => {
    target.value = item
    cancellation.value?.open()
}
const cancel = () => {
    if (target.value) {
        router.post(
            `/reservations/${target.value.id}/cancellation`,
            {},
            { ...options, onError: () => cancellation.value?.close() },
        )
    }
}

const card =
    'rounded-xl border border-line bg-surface aria-[current=date]:border-leaf aria-[current=date]:bg-leaf aria-[current=date]:text-white aria-pressed:border-leaf aria-pressed:bg-leaf aria-pressed:text-white'
const action =
    'flex min-h-11 items-center justify-center rounded-[10px] border border-line-strong bg-surface px-3.5 text-[15px] font-semibold'
</script>

<template>
    <AppLayout :title="t('Reserve a meal')">
        <ReservationTabs />
        <div class="flex flex-col gap-8 lg:flex-row lg:items-start">
            <p v-if="!date || !meal" class="flex-1 rounded-xl border border-line bg-surface p-6">
                {{ t('There is no published menu for the next few days yet.') }}
            </p>
            <div v-else class="flex min-w-0 flex-1 flex-col gap-7">
                <section class="flex flex-col gap-2.5">
                    <h2 class="text-lg font-bold">{{ t('Day') }}</h2>
                    <div class="grid grid-cols-[repeat(auto-fill,minmax(92px,1fr))] gap-2">
                        <component
                            :is="item.closed ? 'div' : Link"
                            v-for="item in days"
                            :key="item.date"
                            :href="item.closed ? undefined : `/reservations?date=${item.date}`"
                            :preserve-scroll="item.closed ? undefined : true"
                            :aria-current="item.date === date ? 'date' : undefined"
                            class="flex min-h-[88px] flex-col items-center justify-center p-2"
                            :class="item.closed ? 'rounded-xl bg-muted text-ink-soft' : card"
                        >
                            <span class="text-sm">{{ item.week }}</span>
                            <span class="font-display text-[26px] leading-[1.1] font-bold">{{ item.number }}</span>
                            <span class="text-[13px]">{{ item.tag }}</span>
                        </component>
                    </div>
                </section>

                <section class="flex flex-col gap-2.5">
                    <h2 class="text-lg font-bold">{{ t('Meal') }}</h2>
                    <div class="grid gap-2 sm:grid-cols-2">
                        <button
                            v-for="item in meals"
                            :key="item.key"
                            type="button"
                            :aria-pressed="item.key === mealKey"
                            class="flex min-h-[76px] items-center justify-between gap-3 px-4.5 py-3 text-left"
                            :class="card"
                            @click="mealKey = item.key"
                        >
                            <span class="flex flex-col">
                                <span class="text-lg font-bold">{{ item.name }}</span>
                                <span v-if="item.late && item.lateFee" class="text-sm">{{
                                    t('After the :deadline deadline (+ :fee)', {
                                        deadline: item.deadline,
                                        fee: brl(item.lateFee),
                                    })
                                }}</span>
                                <span v-else-if="item.late" class="text-sm">{{
                                    t('After the :deadline deadline', { deadline: item.deadline })
                                }}</span>
                                <span v-else class="text-sm">{{
                                    item.lateFee
                                        ? t('Until :deadline on the day. After that, :price', {
                                              deadline: item.deadline,
                                              price: brl(item.price + item.lateFee),
                                          })
                                        : t('Until :deadline on the day', { deadline: item.deadline })
                                }}</span>
                            </span>
                            <span class="text-lg font-semibold whitespace-nowrap">{{ brl(item.price) }}</span>
                        </button>
                    </div>
                </section>

                <template v-if="meal.dishes.length">
                    <section class="flex flex-col gap-2.5">
                        <h2 class="text-lg font-bold">
                            {{ t('Dishes') }}
                            <span class="text-[15px] font-normal text-ink-soft">{{
                                t('(up to :count meals per reservation)', { count: maxMeals })
                            }}</span>
                        </h2>
                        <DishPicker
                            :dishes="meal.dishes"
                            :counts="counts"
                            :full="quantity >= maxMeals"
                            @change="change"
                        />
                    </section>

                    <section v-if="meal.slots.length" class="flex flex-col gap-2.5">
                        <h2 class="text-lg font-bold">{{ t('Time') }}</h2>
                        <TimePicker :slots="meal.slots" :selected="slot?.time" @select="chosenTime = $event" />
                    </section>

                    <section class="flex flex-col gap-2.5">
                        <label for="notes" class="text-lg font-bold"
                            >{{ t('Allergies or notes') }}
                            <span class="text-[15px] font-normal text-ink-soft">{{ t('(optional)') }}</span></label
                        >
                        <textarea
                            id="notes"
                            v-model="notes"
                            rows="2"
                            maxlength="255"
                            :placeholder="t('E.g., lactose-free')"
                            class="w-full rounded-xl border border-line-strong bg-surface px-4 py-3"
                        />
                    </section>
                </template>
            </div>

            <aside class="flex flex-col gap-7 lg:w-[360px] lg:flex-none">
                <section
                    v-if="date && meal && day"
                    :aria-label="t('Summary')"
                    class="flex flex-col gap-4 rounded-2xl bg-leaf-dark p-6 text-white"
                >
                    <div>
                        <h2 class="mb-1 font-display text-2xl leading-tight font-bold">
                            {{
                                slot
                                    ? t(':meal, :day at :time', { meal: meal.name, day: day.label, time: slot.time })
                                    : `${meal.name}, ${day.label}`
                            }}
                        </h2>
                        <p v-for="dish in picked" :key="dish.id" class="text-[#cfe0d6]">
                            {{ dish.quantity }}× {{ dish.name }}
                        </p>
                    </div>
                    <div class="flex flex-col gap-1.5 border-t border-[#3f6955] pt-4 tabular-nums">
                        <div class="flex justify-between text-[#cfe0d6]">
                            <span>{{ t('Current balance') }}</span><span>{{ brl(balance) }}</span>
                        </div>
                        <div class="flex justify-between text-xl font-bold">
                            <span>{{ t('Total') }}</span><span>{{ brl(total) }}</span>
                        </div>
                        <div v-if="!blocker" class="flex justify-between text-[#cfe0d6]">
                            <span>{{ t('Balance after reserving') }}</span><span>{{ brl(-missing) }}</span>
                        </div>
                    </div>
                    <p v-if="!blocker && meal.late" class="text-[#ffd77a]">
                        <template v-if="meal.lateFee">{{
                            t('Includes :amount for reserving after the deadline.', {
                                amount: brl(meal.lateFee * quantity),
                            })
                        }}</template>
                        {{ t('This reservation cannot be cancelled.') }}
                    </p>
                    <p v-if="error" role="alert" class="rounded-xl bg-surface px-4 py-3 font-semibold text-danger">
                        {{ error }}
                    </p>
                    <p v-if="blocker" aria-live="polite">{{ blocker }}</p>
                    <button
                        v-else
                        type="button"
                        :disabled="sending"
                        class="min-h-[52px] rounded-xl bg-sun text-[17px] font-bold text-on-sun disabled:opacity-60"
                        @click="confirmation?.open()"
                    >
                        {{ t('Confirm reservation') }}
                    </button>
                </section>

                <section class="flex flex-col gap-2.5">
                    <h2 class="text-lg font-bold">{{ t('Upcoming reservations') }}</h2>
                    <p v-if="!upcoming.length" class="text-ink-soft">{{ t('No reservations for now.') }}</p>
                    <div
                        v-for="item in upcoming"
                        :key="item.id"
                        class="flex items-center justify-between gap-3 border-t border-line pt-3"
                    >
                        <div>
                            <div class="font-semibold">{{ item.title }}</div>
                            <div class="text-[15px] text-ink-soft">{{ item.detail }}</div>
                        </div>
                        <div v-if="item.canCancel" class="flex flex-none flex-col gap-2">
                            <Link
                                :href="`/reservations/${item.id}/edit`"
                                :aria-label="t('Change :name', { name: item.title })"
                                :class="action"
                                >{{ t('Change') }}</Link
                            >
                            <button
                                type="button"
                                :disabled="sending"
                                :aria-label="t('Cancel :name', { name: item.title })"
                                :class="action"
                                @click="askCancellation(item)"
                            >
                                {{ t('Cancel') }}
                            </button>
                        </div>
                    </div>
                    <p class="text-sm text-ink-soft">
                        {{
                            t(
                                'You can change or cancel before the deadline. When you cancel, the credit goes back to your balance.',
                            )
                        }}
                    </p>
                </section>
            </aside>
        </div>

        <ReservationConfirmation
            v-if="meal && day && slot"
            ref="confirmation"
            :title="t('Make this reservation?')"
            :confirm-label="t('Yes, reserve')"
            :amount-label="t('Charged to your balance now')"
            :amount="total"
            :balance-label="t('Balance after reserving')"
            :balance-after="-missing"
            :warning="meal.late ? t('This reservation cannot be cancelled.') : null"
            :sending="sending"
            @confirm="book"
        >
            <div>
                <p class="font-semibold">
                    {{ t(':meal, :day at :time', { meal: meal.name, day: day.label, time: slot.time }) }}
                </p>
                <p v-for="dish in picked" :key="dish.id">{{ dish.quantity }}× {{ dish.name }}</p>
                <p v-if="notes.trim()" class="break-words text-ink-soft">
                    {{ t('Notes: :notes', { notes: notes.trim() }) }}
                </p>
            </div>
        </ReservationConfirmation>

        <ReservationConfirmation
            ref="cancellation"
            :title="t('Cancel this reservation?')"
            :confirm-label="t('Yes, cancel')"
            :amount-label="t('Goes back to your balance')"
            :amount="target?.total ?? 0"
            :balance-label="t('Balance after cancelling')"
            :balance-after="balance + (target?.total ?? 0)"
            :sending="sending"
            @confirm="cancel"
        >
            <div>
                <p class="font-semibold">{{ target?.title }}</p>
                <p>{{ target?.detail }}</p>
            </div>
        </ReservationConfirmation>
    </AppLayout>
</template>
