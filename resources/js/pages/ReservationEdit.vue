<script setup lang="ts">
import { Link, useForm, usePage } from '@inertiajs/vue3'
import { computed, ref } from 'vue'

import DishPicker from '../Components/DishPicker.vue'
import ReservationConfirmation from '../Components/ReservationConfirmation.vue'
import TimePicker from '../Components/TimePicker.vue'
import AppLayout from '../Layouts/AppLayout.vue'
import { useUser } from '../lib/auth'
import { t } from '../lib/i18n'
import { brl } from '../lib/money'
import type { MealOption, Slot } from '../types'

interface ReservedDish {
    dish_id: number | null
    dish_name: string
    quantity: number
}

const props = defineProps<{
    reservation: {
        id: number
        title: string
        time: string
        quantity: number
        notes: string | null
        total: number
        price: number
        items: ReservedDish[]
    }
    meal: MealOption
}>()

const page = usePage()
const user = useUser()
const balance = computed(() => user.value.balance)
const error = computed(() => page.props.errors.reservation ?? page.props.errors.balance ?? page.props.errors.notes)

const onMenu = props.reservation.items.filter((item) => props.meal.dishes.some((dish) => dish.id === item.dish_id))
const removed = props.reservation.items.filter((item) => !onMenu.includes(item))
const before = onMenu.length === 1 && !removed.length ? onMenu[0].dish_id : null
const dishId = ref(before)
const dish = computed(() => props.meal.dishes.find((item) => item.id === dishId.value))

const slots = computed<Slot[]>(() => {
    const { time, quantity: own } = props.reservation
    const list = props.meal.slots.map((slot) => (slot.time === time ? { ...slot, left: slot.left + own } : slot))
    return list.some((slot) => slot.time === time) ? list : [{ time, left: own }, ...list]
})
const time = ref(props.reservation.time)
const slot = computed(() => slots.value.find((item) => item.time === time.value) ?? slots.value[0])

const refund = props.reservation.total - props.reservation.price
const notes = ref(props.reservation.notes ?? '')
const changed = computed(
    () =>
        props.reservation.quantity > 1 ||
        dishId.value !== before ||
        slot.value.time !== props.reservation.time ||
        notes.value !== (props.reservation.notes ?? ''),
)
const blocker = computed(() => {
    if (!dish.value) {
        return t('Choose a dish. To give up the meal, go back and cancel the reservation.')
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
            dish_id: dishId.value,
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
                <p v-if="reservation.quantity > 1" class="rounded-xl border border-line bg-surface px-4 py-3">
                    {{
                        t(
                            'This reservation has :count meals, from before the limit of one per person. If you change it, only one remains and :amount goes back to your balance.',
                            { count: reservation.quantity, amount: brl(refund) },
                        )
                    }}
                </p>
                <p v-if="removed.length" class="rounded-xl border border-line bg-surface px-4 py-3">
                    {{ t('No longer on the menu:') }}
                    <strong>{{ removed.map((item) => item.dish_name).join(', ') }}</strong>.
                    {{ t('If you change the reservation, you need to choose another dish instead.') }}
                </p>
                <section class="flex flex-col gap-2.5">
                    <h2 class="text-lg font-bold">{{ t('Dish') }}</h2>
                    <DishPicker v-model="dishId" :dishes="meal.dishes" />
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
                    <p v-if="dish" class="text-[#cfe0d6]">{{ dish.name }}</p>
                </div>
                <div class="flex flex-col gap-1.5 border-t border-[#3f6955] pt-4 tabular-nums">
                    <div class="flex justify-between text-[#cfe0d6]">
                        <span>{{ t('Already paid') }}</span><span>{{ brl(reservation.total) }}</span>
                    </div>
                    <div v-if="refund" class="flex justify-between text-xl font-bold">
                        <span>{{ t('Goes back to your balance') }}</span><span>{{ brl(refund) }}</span>
                    </div>
                    <div v-else>{{ t('Changing costs nothing.') }}</div>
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
            :amount-label="t('Goes back to your balance')"
            :amount="refund"
            :balance-label="t('Balance after the change')"
            :balance-after="balance + refund"
            :sending="form.processing"
            @confirm="save"
        >
            <div>
                <p class="font-semibold">{{ reservation.title }}</p>
                <p v-if="slot.time !== reservation.time">{{ t('New time: :time', { time: slot.time }) }}</p>
                <p v-if="dish">{{ dish.name }}</p>
                <p v-if="notes.trim()" class="break-words text-ink-soft">
                    {{ t('Notes: :notes', { notes: notes.trim() }) }}
                </p>
            </div>
        </ReservationConfirmation>
    </AppLayout>
</template>
