<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'

import PrimaryButton from '../../Components/PrimaryButton.vue'
import SecondaryButton from '../../Components/SecondaryButton.vue'
import TextField from '../../Components/TextField.vue'
import AppLayout from '../../Layouts/AppLayout.vue'
import type { MealKey } from '../../types'

interface MealPrices {
    price: string
    deadline: string
    late_fee: string
}

interface MealForm extends MealPrices {
    slots: { key: number; time: string; seats: string }[]
}

const props = defineProps<{
    meals: (MealPrices & { key: MealKey; name: string; slots: { time: string; seats: number }[] })[]
    alerts: { low_balance: string; reminder_hours: number }
}>()

let nextKey = 0
const slotRow = (time = '', seats = '') => ({ key: nextKey++, time, seats })
const mealForms = Object.fromEntries(
    props.meals.map(({ key, price, deadline, late_fee, slots }) => [
        key,
        { price, deadline, late_fee, slots: slots.map((slot) => slotRow(slot.time, String(slot.seats))) },
    ]),
) as Record<MealKey, MealForm>

const form = useForm({
    alerts: { ...props.alerts },
    meals: mealForms,
})
const errorOf = (key: string) => (form.errors as Record<string, string | undefined>)[key]
const withoutKeys = (meal: MealForm) => ({ ...meal, slots: meal.slots.map(({ time, seats }) => ({ time, seats })) })
const save = () =>
    form
        .transform((data) => ({
            ...data,
            meals: { lunch: withoutKeys(data.meals.lunch), dinner: withoutKeys(data.meals.dinner) },
        }))
        .put('/administracao/precos', { preserveScroll: true, preserveState: 'errors' })

const currency = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' })
const toNumber = (text: string) => (/^\d+([.,]\d{1,2})?$/.test(text) ? Number(text.replace(',', '.')) : null)

function summary({ price, deadline, late_fee }: MealPrices) {
    const base = toNumber(price)
    const fee = toNumber(late_fee)
    if (!base || fee === null || !deadline) {
        return 'Preencha o prazo e valores como 8,00. Use 0 para não cobrar acréscimo.'
    }
    if (fee === 0) {
        return `O cliente paga ${currency.format(base)} em qualquer horário.`
    }
    return `O cliente paga ${currency.format(base)} até as ${deadline} e ${currency.format(base + fee)} depois disso.`
}
</script>

<template>
    <AppLayout title="Preços e horários">
        <form class="flex flex-col gap-7" @submit.prevent="save">
            <section
                v-for="meal in meals"
                :key="meal.key"
                :aria-label="meal.name"
                class="flex flex-col gap-4 rounded-xl border border-line bg-white p-6"
            >
                <h2 class="text-[22px] font-bold">{{ meal.name }}</h2>
                <div class="flex flex-wrap gap-4">
                    <TextField
                        v-model="form.meals[meal.key].price"
                        label="Preço por refeição (R$)"
                        inputmode="decimal"
                        required
                        class-name="flex-[1_1_200px]"
                        :error="errorOf(`meals.${meal.key}.price`)"
                    />
                    <TextField
                        v-model="form.meals[meal.key].deadline"
                        label="Reservar até"
                        type="time"
                        required
                        class-name="flex-[1_1_200px]"
                        :error="errorOf(`meals.${meal.key}.deadline`)"
                    />
                    <TextField
                        v-model="form.meals[meal.key].late_fee"
                        label="Acréscimo fora do prazo (R$)"
                        inputmode="decimal"
                        required
                        class-name="flex-[1_1_200px]"
                        :error="errorOf(`meals.${meal.key}.late_fee`)"
                    />
                </div>
                <p aria-live="polite" class="text-ink-soft">{{ summary(form.meals[meal.key]) }}</p>
                <fieldset class="flex flex-col gap-3 border-t border-line pt-4">
                    <legend class="float-left mb-3 text-lg font-bold">Horários e vagas</legend>
                    <div
                        v-for="(slot, index) in form.meals[meal.key].slots"
                        :key="slot.key"
                        class="flex flex-wrap items-start gap-4"
                    >
                        <TextField
                            v-model="slot.time"
                            label="Horário"
                            type="time"
                            required
                            class-name="w-[150px]"
                            :error="errorOf(`meals.${meal.key}.slots.${index}.time`)"
                        />
                        <TextField
                            v-model="slot.seats"
                            label="Vagas"
                            inputmode="numeric"
                            required
                            class-name="w-[110px]"
                            :error="errorOf(`meals.${meal.key}.slots.${index}.seats`)"
                        />
                        <SecondaryButton
                            class="mt-8 min-h-[52px]"
                            :aria-label="`Remover horário ${slot.time}`"
                            @click="form.meals[meal.key].slots.splice(index, 1)"
                            >Remover</SecondaryButton
                        >
                    </div>
                    <p v-if="errorOf(`meals.${meal.key}.slots`)" role="alert" class="text-danger">
                        {{ errorOf(`meals.${meal.key}.slots`) }}
                    </p>
                    <SecondaryButton class="self-start" @click="form.meals[meal.key].slots.push(slotRow())"
                        >Adicionar horário</SecondaryButton
                    >
                </fieldset>
            </section>
            <section
                aria-labelledby="alerts-title"
                class="flex flex-col gap-4 rounded-xl border border-line bg-white p-6"
            >
                <h2 id="alerts-title" class="text-[22px] font-bold">Avisos por e-mail</h2>
                <div class="flex flex-wrap gap-4">
                    <TextField
                        v-model="form.alerts.low_balance"
                        label="Avisar saldo abaixo de (R$)"
                        inputmode="decimal"
                        required
                        class-name="flex-[1_1_200px]"
                        :error="errorOf('alerts.low_balance')"
                    />
                    <div class="flex flex-[1_1_200px] flex-col gap-2">
                        <label for="reminder-hours" class="font-semibold">Lembrar do prazo</label>
                        <select
                            id="reminder-hours"
                            v-model.number="form.alerts.reminder_hours"
                            class="min-h-[52px] rounded-xl border border-line-strong bg-white px-3 text-[17px]"
                        >
                            <option v-for="hours in 6" :key="hours" :value="hours">
                                {{ hours }} {{ hours === 1 ? 'hora' : 'horas' }} antes
                            </option>
                        </select>
                        <p v-if="errorOf('alerts.reminder_hours')" role="alert" class="text-danger">
                            {{ errorOf('alerts.reminder_hours') }}
                        </p>
                    </div>
                </div>
                <p class="text-ink-soft">
                    Cada cliente liga ou desliga os avisos em “Minha conta”. O lembrete começa desligado. Use 0 no saldo
                    para não avisar ninguém.
                </p>
            </section>
            <div class="flex flex-wrap items-center gap-4">
                <PrimaryButton :disabled="form.processing || !form.isDirty">Salvar</PrimaryButton>
                <span v-if="form.isDirty" class="font-semibold">Alterações não salvas</span>
            </div>
            <p class="text-[15px] text-ink-soft">
                As mudanças de preço e horário valem para novas reservas. As já feitas mantêm o valor e o horário.
            </p>
        </form>
    </AppLayout>
</template>
