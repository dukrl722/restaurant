<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'

import PrimaryButton from '../../Components/PrimaryButton.vue'
import SecondaryButton from '../../Components/SecondaryButton.vue'
import TextField from '../../Components/TextField.vue'
import AppLayout from '../../Layouts/AppLayout.vue'
import { t, tc } from '../../lib/i18n'
import type { Category, CategoryKey, MealKey } from '../../types'

interface MealPrices {
    prices: Record<CategoryKey, string>
    deadline: string
    late_fees: Record<CategoryKey, string>
}

interface MealForm extends MealPrices {
    slots: { key: number; time: string; seats: string }[]
}

const props = defineProps<{
    categories: Category[]
    meals: (MealPrices & { key: MealKey; name: string; slots: { time: string; seats: number }[] })[]
    alerts: { low_balance: string; reminder_hours: number }
}>()

let nextKey = 0
const slotRow = (time = '', seats = '') => ({ key: nextKey++, time, seats })
const mealForms = Object.fromEntries(
    props.meals.map(({ key, prices, deadline, late_fees, slots }) => [
        key,
        {
            prices: { ...prices },
            deadline,
            late_fees: { ...late_fees },
            slots: slots.map((slot) => slotRow(slot.time, String(slot.seats))),
        },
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
        .put('/admin/settings', { preserveScroll: true, preserveState: 'errors' })

const currency = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' })
const toNumber = (text: string) => (/^\d+([.,]\d{1,2})?$/.test(text) ? Number(text.replace(',', '.')) : null)

function summary({ prices, deadline, late_fees }: MealPrices) {
    const rows = props.categories.map(({ value, name }) => ({
        name,
        price: toNumber(prices[value]),
        fee: toNumber(late_fees[value]),
    }))
    if (!deadline || rows.some(({ price, fee }) => !price || fee === null)) {
        return t('Fill in the deadline and amounts like 8,00. Use 0 for no late fee.')
    }
    if (rows.every(({ fee }) => fee === 0)) {
        return t('Each category pays its price at any time.')
    }
    return t('Each category pays its price until :deadline. After that: :prices.', {
        deadline,
        prices: rows.map(({ name, price, fee }) => `${name} ${currency.format((price ?? 0) + (fee ?? 0))}`).join(', '),
    })
}
</script>

<template>
    <AppLayout :title="t('Prices and times')">
        <form class="flex flex-col gap-7" @submit.prevent="save">
            <section
                v-for="meal in meals"
                :key="meal.key"
                :aria-label="meal.name"
                class="flex flex-col gap-4 rounded-xl border border-line bg-surface p-6"
            >
                <h2 class="text-[22px] font-bold">{{ meal.name }}</h2>
                <fieldset class="flex flex-wrap gap-4">
                    <legend class="float-left mb-3 w-full text-lg font-bold">{{ t('Price per meal (R$)') }}</legend>
                    <TextField
                        v-for="category in categories"
                        :key="category.value"
                        v-model="form.meals[meal.key].prices[category.value]"
                        :label="category.name"
                        inputmode="decimal"
                        required
                        class-name="flex-[1_1_160px]"
                        :error="errorOf(`meals.${meal.key}.prices.${category.value}`)"
                    />
                </fieldset>
                <TextField
                    v-model="form.meals[meal.key].deadline"
                    :label="t('Reserve until')"
                    type="time"
                    required
                    class-name="max-w-[320px]"
                    :error="errorOf(`meals.${meal.key}.deadline`)"
                />
                <fieldset class="flex flex-wrap gap-4">
                    <legend class="float-left mb-3 w-full text-lg font-bold">
                        {{ t('Late fee, added to the price after that time (R$)') }}
                    </legend>
                    <TextField
                        v-for="category in categories"
                        :key="category.value"
                        v-model="form.meals[meal.key].late_fees[category.value]"
                        :label="category.name"
                        inputmode="decimal"
                        required
                        class-name="flex-[1_1_160px]"
                        :error="errorOf(`meals.${meal.key}.late_fees.${category.value}`)"
                    />
                </fieldset>
                <p aria-live="polite" class="text-ink-soft">{{ summary(form.meals[meal.key]) }}</p>
                <fieldset class="flex flex-col gap-3 border-t border-line pt-4">
                    <legend class="float-left mb-3 text-lg font-bold">{{ t('Times and seats') }}</legend>
                    <div
                        v-for="(slot, index) in form.meals[meal.key].slots"
                        :key="slot.key"
                        class="flex flex-wrap items-start gap-4"
                    >
                        <TextField
                            v-model="slot.time"
                            :label="t('Time')"
                            type="time"
                            required
                            class-name="w-[150px]"
                            :error="errorOf(`meals.${meal.key}.slots.${index}.time`)"
                        />
                        <TextField
                            v-model="slot.seats"
                            :label="t('Seats')"
                            inputmode="numeric"
                            required
                            class-name="w-[110px]"
                            :error="errorOf(`meals.${meal.key}.slots.${index}.seats`)"
                        />
                        <SecondaryButton
                            class="mt-8 min-h-[52px]"
                            :aria-label="t('Remove time :time', { time: slot.time })"
                            @click="form.meals[meal.key].slots.splice(index, 1)"
                            >{{ t('Remove') }}</SecondaryButton
                        >
                    </div>
                    <p v-if="errorOf(`meals.${meal.key}.slots`)" role="alert" class="text-danger">
                        {{ errorOf(`meals.${meal.key}.slots`) }}
                    </p>
                    <SecondaryButton class="self-start" @click="form.meals[meal.key].slots.push(slotRow())">{{
                        t('Add time')
                    }}</SecondaryButton>
                </fieldset>
            </section>
            <section
                aria-labelledby="alerts-title"
                class="flex flex-col gap-4 rounded-xl border border-line bg-surface p-6"
            >
                <h2 id="alerts-title" class="text-[22px] font-bold">{{ t('Email alerts') }}</h2>
                <div class="flex flex-wrap gap-4">
                    <TextField
                        v-model="form.alerts.low_balance"
                        :label="t('Alert when balance is below (R$)')"
                        inputmode="decimal"
                        required
                        class-name="flex-[1_1_200px]"
                        :error="errorOf('alerts.low_balance')"
                    />
                    <div class="flex flex-[1_1_200px] flex-col gap-2">
                        <label for="reminder-hours" class="font-semibold">{{ t('Remind about the deadline') }}</label>
                        <select
                            id="reminder-hours"
                            v-model.number="form.alerts.reminder_hours"
                            class="min-h-[52px] rounded-xl border border-line-strong bg-surface px-3 text-[17px]"
                        >
                            <option v-for="hours in 6" :key="hours" :value="hours">
                                {{ tc(':count hour before|:count hours before', hours) }}
                            </option>
                        </select>
                        <p v-if="errorOf('alerts.reminder_hours')" role="alert" class="text-danger">
                            {{ errorOf('alerts.reminder_hours') }}
                        </p>
                    </div>
                </div>
                <p class="text-ink-soft">
                    {{
                        t(
                            'Each customer turns the alerts on or off in “My account”. The reminder starts turned off. Use 0 for the balance to alert no one.',
                        )
                    }}
                </p>
            </section>
            <div class="flex flex-wrap items-center gap-4">
                <PrimaryButton :disabled="form.processing || !form.isDirty">{{ t('Save') }}</PrimaryButton>
                <span v-if="form.isDirty" class="font-semibold">{{ t('Unsaved changes') }}</span>
            </div>
            <p class="text-[15px] text-ink-soft">
                {{ t('Price and time changes apply to new reservations. Existing ones keep their price and time.') }}
            </p>
        </form>
    </AppLayout>
</template>
