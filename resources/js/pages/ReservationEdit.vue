<script setup lang="ts">
import { Link, useForm, usePage } from '@inertiajs/vue3'
import { computed, reactive, ref } from 'vue'

import DishPicker from '../Components/DishPicker.vue'
import TimePicker from '../Components/TimePicker.vue'
import AppLayout from '../Layouts/AppLayout.vue'
import { useUser } from '../lib/auth'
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
        return 'Escolha pelo menos um prato. Para desistir da refeição, volte e cancele a reserva.'
    }
    if (quantity.value > slot.value.left) {
        return `Só há ${slot.value.left} ${slot.value.left === 1 ? 'vaga' : 'vagas'} às ${slot.value.time}. Escolha outro horário.`
    }
    if (difference.value > balance.value) {
        return `Saldo insuficiente. Faltam ${brl(difference.value - balance.value)}. Adicione mais em “Créditos”.`
    }
    if (!changed.value) {
        return 'Mude o que quiser e confirme aqui.'
    }
    return null
})

const form = useForm({})
const save = () =>
    form
        .transform(() => ({
            time: slot.value.time,
            notes: notes.value,
            total: total.value,
            items: picked.value.map((dish) => ({ dish_id: dish.id, quantity: dish.quantity })),
        }))
        .put(`/reservas/${props.reservation.id}`, { preserveScroll: true, preserveState: 'errors' })
</script>

<template>
    <AppLayout title="Alterar reserva">
        <div class="flex flex-col gap-8 lg:flex-row lg:items-start">
            <div class="flex min-w-0 flex-1 flex-col gap-7">
                <div>
                    <h2 class="text-lg font-bold">{{ reservation.title }}</h2>
                    <p class="text-ink-soft">Para mudar o dia ou a refeição, cancele esta reserva e faça outra.</p>
                </div>
                <p v-if="removed.length" class="rounded-xl border border-line bg-white px-4 py-3">
                    Saiu do cardápio: <strong>{{ removed.map((item) => item.dish_name).join(', ') }}</strong>. Se você
                    alterar a reserva, precisa escolher outro prato no lugar.
                </p>
                <section class="flex flex-col gap-2.5">
                    <h2 class="text-lg font-bold">
                        Pratos
                        <span class="text-[15px] font-normal text-ink-soft"
                            >(até {{ maxMeals }} refeições por reserva)</span
                        >
                    </h2>
                    <DishPicker :dishes="meal.dishes" :counts="counts" :full="quantity >= maxMeals" @change="change" />
                </section>
                <section class="flex flex-col gap-2.5">
                    <h2 class="text-lg font-bold">Horário</h2>
                    <TimePicker :slots="slots" :selected="slot.time" @select="time = $event" />
                </section>
                <section class="flex flex-col gap-2.5">
                    <label for="notes" class="text-lg font-bold"
                        >Alergias ou observações
                        <span class="text-[15px] font-normal text-ink-soft">(opcional)</span></label
                    >
                    <textarea
                        id="notes"
                        v-model="notes"
                        rows="2"
                        maxlength="255"
                        placeholder="Ex.: sem lactose"
                        class="w-full rounded-xl border border-line-strong bg-white px-4 py-3"
                    />
                </section>
            </div>

            <section
                aria-label="Resumo"
                class="flex flex-col gap-4 rounded-2xl bg-leaf-dark p-6 text-white lg:w-[360px] lg:flex-none"
            >
                <div>
                    <h2 class="mb-1 font-display text-2xl leading-tight font-bold">
                        {{ meal.name }} às {{ slot.time }}
                    </h2>
                    <p v-for="dish in picked" :key="dish.id" class="text-[#cfe0d6]">
                        {{ dish.quantity }}× {{ dish.name }}
                    </p>
                </div>
                <div class="flex flex-col gap-1.5 border-t border-[#3f6955] pt-4 tabular-nums">
                    <div class="flex justify-between text-[#cfe0d6]">
                        <span>Já pago</span><span>{{ brl(reservation.total) }}</span>
                    </div>
                    <div class="flex justify-between text-[#cfe0d6]">
                        <span>Novo total</span><span>{{ brl(total) }}</span>
                    </div>
                    <div v-if="quantity" class="flex justify-between text-xl font-bold">
                        <span>{{ difference < 0 ? 'Volta para o saldo' : 'A pagar agora' }}</span
                        ><span>{{ brl(Math.abs(difference)) }}</span>
                    </div>
                </div>
                <p v-if="error" role="alert" class="rounded-xl bg-white px-4 py-3 font-semibold text-danger">
                    {{ error }}
                </p>
                <p v-if="blocker" aria-live="polite">{{ blocker }}</p>
                <button
                    v-else
                    type="button"
                    :disabled="form.processing"
                    class="min-h-[52px] rounded-xl bg-sun text-[17px] font-bold text-ink disabled:opacity-60"
                    @click="save"
                >
                    Confirmar alteração
                </button>
                <Link href="/reservas" class="flex min-h-11 items-center justify-center font-semibold underline"
                    >Voltar sem alterar</Link
                >
            </section>
        </div>
    </AppLayout>
</template>
