<script setup lang="ts">
import { Link, useForm, usePage } from '@inertiajs/vue3'
import { computed, reactive, ref } from 'vue'

import DishPicker from '../Components/DishPicker.vue'
import ReservationConfirmation from '../Components/ReservationConfirmation.vue'
import TimePicker from '../Components/TimePicker.vue'
import AppLayout from '../Layouts/AppLayout.vue'
import { useUser } from '../lib/auth'
import { t, tc } from '../lib/i18n'
import { brl } from '../lib/money'
import type { Dish, MealOption, Slot } from '../types'

interface ReservedDish {
    dish_id: number | null
    dish_name: string
    quantity: number
}

const props = defineProps<{
    maxMeals: number
    reservation: {
        id: number
        title: string
        time: string
        quantity: number
        notes: string | null
        total: number
        prices: number[]
        items: ReservedDish[]
    }
    meal: MealOption
}>()

const page = usePage()
const user = useUser()
const balance = computed(() => user.value.balance)
const error = computed(() => page.props.errors.reservation ?? page.props.errors.balance ?? page.props.errors.notes)

const onMenu = (item: ReservedDish) => props.meal.dishes.some((dish) => dish.id === item.dish_id)
const removed = computed(() => props.reservation.items.filter((item) => !onMenu(item)))
const before: Record<string, number> = Object.fromEntries(
    props.reservation.items.filter(onMenu).map((item) => [String(item.dish_id), item.quantity]),
)
const counts = reactive<Record<string, number>>({ ...before })
const change = (dish: Dish, by: number) => (counts[dish.id] = (counts[dish.id] ?? 0) + by)
const picked = computed(() =>
    props.meal.dishes.filter((dish) => counts[dish.id] > 0).map((dish) => ({ ...dish, quantity: counts[dish.id] })),
)
const quantity = computed(() => picked.value.reduce((sum, dish) => sum + dish.quantity, 0))

const slots = computed<Slot[]>(() => {
    const { time, quantity: own } = props.reservation
    const list = props.meal.slots.map((slot) => (slot.time === time ? { ...slot, left: slot.left + own } : slot))
    return list.some((slot) => slot.time === time) ? list : [{ time, left: own }, ...list]
})
const time = ref(props.reservation.time)
const slot = computed(() => slots.value.find((item) => item.time === time.value) ?? slots.value[0])

const total = computed(() =>
    Array.from({ length: quantity.value }, (_, index) => props.reservation.prices[index] ?? props.meal.price).reduce(
        (sum, price) => sum + price,
        0,
    ),
)
const difference = computed(() => total.value - props.reservation.total)
const notes = ref(props.reservation.notes ?? '')
const changed = computed(
    () =>
        removed.value.length > 0 ||
        slot.value.time !== props.reservation.time ||
        notes.value !== (props.reservation.notes ?? '') ||
        props.meal.dishes.some((dish) => (counts[dish.id] ?? 0) !== (before[dish.id] ?? 0)),
)
const blocker = computed(() => {
    if (!quantity.value) {
        return t('Choose at least one dish. To give up the meal, go back and cancel the reservation.')
    }
    if (quantity.value > slot.value.left) {
        return tc(
            'There is only :count seat left at :time. Choose another time.|There are only :count seats left at :time. Choose another time.',
            slot.value.left,
            { time: slot.value.time },
        )
    }
    if (difference.value > balance.value) {
        return t('Insufficient balance. You need :amount more. To add credits, contact the administration.', {
            amount: brl(difference.value - balance.value),
        })
    }
    if (!changed.value) {
        return t('Change what you want and confirm here.')
    }
    return null
})

const form = useForm({})
const confirmation = ref<InstanceType<typeof ReservationConfirmation> | null>(null)
const save = () =>
    form
        .transform(() => ({
            time: slot.value.time,
            notes: notes.value,
            total: total.value,
            items: picked.value.map((dish) => ({ dish_id: dish.id, quantity: dish.quantity })),
        }))
        .put(`/reservations/${props.reservation.id}`, {
            preserveScroll: true,
            preserveState: 'errors',
            onError: () => confirmation.value?.close(),
        })
</script>

<template>
    <AppLayout :title="t('Change reservation')">
        <div class="flex flex-col gap-8 lg:flex-row lg:items-start">
            <div class="flex min-w-0 flex-1 flex-col gap-7">
                <div>
                    <h2 class="text-lg font-bold">{{ reservation.title }}</h2>
                    <p class="text-ink-soft">
                        {{ t('To change the day or the meal, cancel this reservation and make another one.') }}
                    </p>
                </div>
                <p v-if="removed.length" class="rounded-xl border border-line bg-surface px-4 py-3">
                    {{ t('No longer on the menu:') }}
                    <strong>{{ removed.map((item) => item.dish_name).join(', ') }}</strong>.
                    {{ t('If you change the reservation, you need to choose another dish instead.') }}
                </p>
                <section class="flex flex-col gap-2.5">
                    <h2 class="text-lg font-bold">
                        {{ t('Dishes') }}
                        <span class="text-[15px] font-normal text-ink-soft">{{
                            t('(up to :count meals per reservation)', { count: maxMeals })
                        }}</span>
                    </h2>
                    <DishPicker :dishes="meal.dishes" :counts="counts" :full="quantity >= maxMeals" @change="change" />
                </section>
                <section class="flex flex-col gap-2.5">
                    <h2 class="text-lg font-bold">{{ t('Time') }}</h2>
                    <TimePicker :slots="slots" :selected="slot.time" @select="time = $event" />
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
            </div>

            <section
                :aria-label="t('Summary')"
                class="flex flex-col gap-4 rounded-2xl bg-leaf-dark p-6 text-white lg:w-[360px] lg:flex-none"
            >
                <div>
                    <h2 class="mb-1 font-display text-2xl leading-tight font-bold">
                        {{ t(':meal at :time', { meal: meal.name, time: slot.time }) }}
                    </h2>
                    <p v-for="dish in picked" :key="dish.id" class="text-[#cfe0d6]">
                        {{ dish.quantity }}× {{ dish.name }}
                    </p>
                </div>
                <div class="flex flex-col gap-1.5 border-t border-[#3f6955] pt-4 tabular-nums">
                    <div class="flex justify-between text-[#cfe0d6]">
                        <span>{{ t('Already paid') }}</span><span>{{ brl(reservation.total) }}</span>
                    </div>
                    <div class="flex justify-between text-[#cfe0d6]">
                        <span>{{ t('New total') }}</span><span>{{ brl(total) }}</span>
                    </div>
                    <div v-if="quantity" class="flex justify-between text-xl font-bold">
                        <span>{{ difference < 0 ? t('Goes back to your balance') : t('To pay now') }}</span
                        ><span>{{ brl(Math.abs(difference)) }}</span>
                    </div>
                </div>
                <p v-if="error" role="alert" class="rounded-xl bg-surface px-4 py-3 font-semibold text-danger">
                    {{ error }}
                </p>
                <p v-if="blocker" aria-live="polite">{{ blocker }}</p>
                <button
                    v-else
                    type="button"
                    :disabled="form.processing"
                    class="min-h-[52px] rounded-xl bg-sun text-[17px] font-bold text-on-sun disabled:opacity-60"
                    @click="confirmation?.open()"
                >
                    {{ t('Confirm change') }}
                </button>
                <Link href="/reservations" class="flex min-h-11 items-center justify-center font-semibold underline">{{
                    t('Go back without changing')
                }}</Link>
            </section>
        </div>

        <ReservationConfirmation
            ref="confirmation"
            :title="t('Change this reservation?')"
            :confirm-label="t('Yes, change')"
            :amount-label="difference < 0 ? t('Goes back to your balance') : t('Charged to your balance now')"
            :amount="Math.abs(difference)"
            :balance-label="t('Balance after the change')"
            :balance-after="balance - difference"
            :sending="form.processing"
            @confirm="save"
        >
            <div>
                <p class="font-semibold">{{ reservation.title }}</p>
                <p v-if="slot.time !== reservation.time">{{ t('New time: :time', { time: slot.time }) }}</p>
                <p v-for="dish in picked" :key="dish.id">{{ dish.quantity }}× {{ dish.name }}</p>
                <p v-if="notes.trim()" class="break-words text-ink-soft">
                    {{ t('Notes: :notes', { notes: notes.trim() }) }}
                </p>
            </div>
        </ReservationConfirmation>
    </AppLayout>
</template>
