<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3'
import { computed, reactive, ref } from 'vue'

import DishPicker from '../Components/DishPicker.vue'
import ReservationTabs from '../Components/ReservationTabs.vue'
import TimePicker from '../Components/TimePicker.vue'
import AppLayout from '../Layouts/AppLayout.vue'
import { useUser } from '../lib/auth'
import { brl } from '../lib/money'
import type { Dish, MealKey, MealOption } from '../types'

interface Upcoming {
    id: number
    title: string
    detail: string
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
        return 'Você já tem reserva para esta refeição. Veja em Próximas reservas.'
    }
    if (!meal.value.dishes.length) {
        return 'O cardápio desta refeição ainda não foi publicado.'
    }
    if (!meal.value.slots.length) {
        return 'Os horários desta refeição já passaram.'
    }
    if (!slot.value) {
        return 'Não há mais vagas nesta refeição.'
    }
    if (!quantity.value) {
        return 'Escolha pelo menos um prato para reservar.'
    }
    if (quantity.value > slot.value.left) {
        return `Só há ${slot.value.left} ${slot.value.left === 1 ? 'vaga' : 'vagas'} às ${slot.value.time}. Escolha outro horário.`
    }
    if (missing.value > 0) {
        return `Saldo insuficiente. Faltam ${brl(missing.value)}. Adicione mais em “Créditos”.`
    }
    return null
})

const notes = ref('')
const sending = ref(false)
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
        '/reservas',
        {
            date: props.date,
            meal: meal.value.key,
            time: slot.value.time,
            notes: notes.value,
            total: total.value,
            items: picked.value.map((dish) => ({ dish_id: dish.id, quantity: dish.quantity })),
        },
        options,
    )
}
const cancel = (item: Upcoming) => {
    if (globalThis.confirm(`Cancelar a reserva de ${item.title}? O valor volta para o seu saldo.`)) {
        router.post(`/reservas/${item.id}/cancelamento`, {}, options)
    }
}

const card =
    'rounded-xl border border-line bg-white aria-[current=date]:border-leaf aria-[current=date]:bg-leaf aria-[current=date]:text-white aria-pressed:border-leaf aria-pressed:bg-leaf aria-pressed:text-white'
const action =
    'flex min-h-11 items-center justify-center rounded-[10px] border border-line-strong bg-white px-3.5 text-[15px] font-semibold'
</script>

<template>
    <AppLayout title="Reservar refeição">
        <ReservationTabs />
        <div class="flex flex-col gap-8 lg:flex-row lg:items-start">
            <p v-if="!date || !meal" class="flex-1 rounded-xl border border-line bg-white p-6">
                Ainda não há cardápio publicado para os próximos dias.
            </p>
            <div v-else class="flex min-w-0 flex-1 flex-col gap-7">
                <section class="flex flex-col gap-2.5">
                    <h2 class="text-lg font-bold">Dia</h2>
                    <div class="grid grid-cols-[repeat(auto-fill,minmax(92px,1fr))] gap-2">
                        <component
                            :is="item.closed ? 'div' : Link"
                            v-for="item in days"
                            :key="item.date"
                            :href="item.closed ? undefined : `/reservas?data=${item.date}`"
                            :preserve-scroll="item.closed ? undefined : true"
                            :aria-current="item.date === date ? 'date' : undefined"
                            class="flex min-h-[88px] flex-col items-center justify-center p-2"
                            :class="item.closed ? 'rounded-xl bg-[#e4e9e6] text-ink-soft' : card"
                        >
                            <span class="text-sm">{{ item.week }}</span>
                            <span class="font-display text-[26px] leading-[1.1] font-bold">{{ item.number }}</span>
                            <span class="text-[13px]">{{ item.tag }}</span>
                        </component>
                    </div>
                </section>

                <section class="flex flex-col gap-2.5">
                    <h2 class="text-lg font-bold">Refeição</h2>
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
                                <span v-if="item.late && item.lateFee" class="text-sm"
                                    >Fora do prazo das {{ item.deadline }}: + {{ brl(item.lateFee) }}</span
                                >
                                <span v-else-if="item.late" class="text-sm">Fora do prazo das {{ item.deadline }}</span>
                                <span v-else class="text-sm"
                                    >Até as {{ item.deadline }} do dia<template v-if="item.lateFee"
                                        >. Depois, {{ brl(item.price + item.lateFee) }}</template
                                    ></span
                                >
                            </span>
                            <span class="text-lg font-semibold whitespace-nowrap">{{ brl(item.price) }}</span>
                        </button>
                    </div>
                </section>

                <template v-if="meal.dishes.length">
                    <section class="flex flex-col gap-2.5">
                        <h2 class="text-lg font-bold">
                            Pratos
                            <span class="text-[15px] font-normal text-ink-soft"
                                >(até {{ maxMeals }} refeições por reserva)</span
                            >
                        </h2>
                        <DishPicker
                            :dishes="meal.dishes"
                            :counts="counts"
                            :full="quantity >= maxMeals"
                            @change="change"
                        />
                    </section>

                    <section v-if="meal.slots.length" class="flex flex-col gap-2.5">
                        <h2 class="text-lg font-bold">Horário</h2>
                        <TimePicker :slots="meal.slots" :selected="slot?.time" @select="chosenTime = $event" />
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
                </template>
            </div>

            <aside class="flex flex-col gap-7 lg:w-[360px] lg:flex-none">
                <section
                    v-if="date && meal && day"
                    aria-label="Resumo"
                    class="flex flex-col gap-4 rounded-2xl bg-leaf-dark p-6 text-white"
                >
                    <div>
                        <h2 class="mb-1 font-display text-2xl leading-tight font-bold">
                            {{ meal.name }}, {{ day.label }}<template v-if="slot"> às {{ slot.time }}</template>
                        </h2>
                        <p v-for="dish in picked" :key="dish.id" class="text-[#cfe0d6]">
                            {{ dish.quantity }}× {{ dish.name }}
                        </p>
                    </div>
                    <div class="flex flex-col gap-1.5 border-t border-[#3f6955] pt-4 tabular-nums">
                        <div class="flex justify-between text-[#cfe0d6]">
                            <span>Saldo atual</span><span>{{ brl(balance) }}</span>
                        </div>
                        <div class="flex justify-between text-xl font-bold">
                            <span>Total</span><span>{{ brl(total) }}</span>
                        </div>
                        <div v-if="!blocker" class="flex justify-between text-[#cfe0d6]">
                            <span>Saldo após reservar</span><span>{{ brl(-missing) }}</span>
                        </div>
                    </div>
                    <p v-if="!blocker && meal.late" class="text-[#ffd77a]">
                        <template v-if="meal.lateFee"
                            >Inclui {{ brl(meal.lateFee * quantity) }} por reservar fora do prazo. </template
                        >Esta reserva não pode ser cancelada.
                    </p>
                    <p v-if="error" role="alert" class="rounded-xl bg-white px-4 py-3 font-semibold text-danger">
                        {{ error }}
                    </p>
                    <p v-if="blocker" aria-live="polite">{{ blocker }}</p>
                    <button
                        v-else
                        type="button"
                        :disabled="sending"
                        class="min-h-[52px] rounded-xl bg-sun text-[17px] font-bold text-ink disabled:opacity-60"
                        @click="book"
                    >
                        Confirmar reserva
                    </button>
                </section>

                <section class="flex flex-col gap-2.5">
                    <h2 class="text-lg font-bold">Próximas reservas</h2>
                    <p v-if="!upcoming.length" class="text-ink-soft">Nenhuma reserva por enquanto.</p>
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
                                :href="`/reservas/${item.id}/edicao`"
                                :aria-label="`Alterar ${item.title}`"
                                :class="action"
                                >Alterar</Link
                            >
                            <button
                                type="button"
                                :disabled="sending"
                                :aria-label="`Cancelar ${item.title}`"
                                :class="action"
                                @click="cancel(item)"
                            >
                                Cancelar
                            </button>
                        </div>
                    </div>
                    <p class="text-sm text-ink-soft">
                        Dá para alterar ou cancelar dentro do prazo. Ao cancelar, o crédito volta para o saldo.
                    </p>
                </section>
            </aside>
        </div>
    </AppLayout>
</template>
