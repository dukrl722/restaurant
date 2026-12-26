<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3'
import { computed, onBeforeUnmount, ref } from 'vue'

import PrimaryButton from '../../Components/PrimaryButton.vue'
import SecondaryButton from '../../Components/SecondaryButton.vue'
import TextField from '../../Components/TextField.vue'
import AppLayout from '../../Layouts/AppLayout.vue'
import { t, tc } from '../../lib/i18n'
import type { Dish, MealKey } from '../../types'

interface MenuDish extends Dish {
    reserved: number
}

const props = defineProps<{
    date: string
    dateLabel: string
    meal: MealKey
    meals: { key: MealKey; name: string }[]
    days: { date: string; week: string; number: string; tag: string }[]
    previousWeek: string
    nextWeek: string
    closed: boolean
    editable: boolean
    dishes: MenuDish[]
    dayReserved: number
}>()

const base = '/administracao/cardapio'
let nextKey = 0
const row = (dish?: MenuDish) => ({
    key: nextKey++,
    id: dish?.id ?? null,
    name: dish?.name ?? '',
    description: dish?.description ?? '',
    reserved: dish?.reserved ?? 0,
})
const form = useForm({ dishes: props.dishes.map((dish) => row(dish)) })
const errorOf = (key: string) => (form.errors as Record<string, string | undefined>)[key]
const mealReserved = computed(() => props.dishes.reduce((sum, dish) => sum + dish.reserved, 0))

const save = () => form.put(`${base}/${props.date}/${props.meal}`, { preserveScroll: true, preserveState: 'errors' })
const toggleDay = () =>
    router.post(
        `/administracao/dias/${props.date}/${props.closed ? 'reabertura' : 'fechamento'}`,
        {},
        { preserveScroll: true },
    )

const copying = ref(false)
const daysBefore = (count: number) => {
    const [year, month, day] = props.date.split('-').map(Number)
    return new Date(Date.UTC(year, month - 1, day - count)).toISOString().slice(0, 10)
}
const copyForm = useForm({ scope: 'day', from: daysBefore(7) })
const copy = () => copyForm.post(`${base}/${props.date}/copias`, { preserveScroll: true, preserveState: 'errors' })

const stopGuard = router.on('before', ({ detail: { visit } }) => {
    if (visit.method === 'get' && !visit.prefetch && form.isDirty) {
        return globalThis.confirm(t('There are unpublished changes. Leave without publishing?'))
    }
})
onBeforeUnmount(stopGuard)
</script>

<template>
    <AppLayout :title="t('Menu')">
        <div class="flex flex-col gap-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-lg font-bold first-letter:uppercase">{{ dateLabel }}</h2>
                <div class="flex gap-2">
                    <Link
                        :href="`${base}/${previousWeek}/${meal}`"
                        class="flex min-h-11 items-center rounded-lg px-3 font-semibold text-link"
                        >{{ t('Previous week') }}</Link
                    >
                    <Link
                        :href="`${base}/${nextWeek}/${meal}`"
                        class="flex min-h-11 items-center rounded-lg px-3 font-semibold text-link"
                        >{{ t('Next week') }}</Link
                    >
                </div>
            </div>
            <div class="grid grid-cols-[repeat(auto-fit,minmax(104px,1fr))] gap-2">
                <Link
                    v-for="day in days"
                    :key="day.date"
                    :href="`${base}/${day.date}/${meal}`"
                    :aria-current="day.date === date ? 'date' : undefined"
                    class="flex min-h-[88px] flex-col items-center justify-center rounded-xl border border-line bg-surface p-2 aria-[current=date]:border-leaf aria-[current=date]:bg-leaf aria-[current=date]:text-white"
                >
                    <span class="text-sm">{{ day.week }}</span>
                    <span class="font-display text-[26px] leading-[1.1] font-bold">{{ day.number }}</span>
                    <span class="text-[13px]">{{ day.tag }}</span>
                </Link>
            </div>
        </div>

        <div class="flex flex-wrap justify-between gap-3">
            <div class="flex gap-2">
                <Link
                    v-for="item in meals"
                    :key="item.key"
                    :href="`${base}/${date}/${item.key}`"
                    :aria-current="item.key === meal ? 'true' : undefined"
                    class="flex min-h-11 items-center rounded-[10px] border border-line bg-surface px-5 font-semibold aria-[current=true]:border-leaf aria-[current=true]:bg-leaf aria-[current=true]:text-white"
                >
                    {{ item.name }}
                </Link>
            </div>
            <div v-if="editable" class="flex flex-wrap gap-2">
                <SecondaryButton v-if="!closed" :aria-expanded="copying" @click="copying = !copying">{{
                    t('Copy menu')
                }}</SecondaryButton>
                <SecondaryButton :disabled="!closed && dayReserved > 0" @click="toggleDay">{{
                    closed
                        ? t('Open this day')
                        : dayReserved > 0
                          ? t('Day with reservations, cannot be closed')
                          : t('Close this day')
                }}</SecondaryButton>
            </div>
        </div>

        <form
            v-if="copying && !closed"
            class="flex flex-col gap-4 rounded-xl border border-line bg-surface p-5"
            @submit.prevent="copy"
        >
            <h2 class="text-lg font-bold">{{ t('Copy menu') }}</h2>
            <div class="flex flex-wrap items-start gap-4">
                <div class="flex flex-[0_1_220px] flex-col gap-2">
                    <label for="copy-scope" class="font-semibold">{{ t('What to copy') }}</label>
                    <select
                        id="copy-scope"
                        v-model="copyForm.scope"
                        class="min-h-[52px] rounded-xl border border-line-strong bg-surface px-3 text-[17px]"
                    >
                        <option value="day">{{ t('One day') }}</option>
                        <option value="week">{{ t('Whole week') }}</option>
                    </select>
                </div>
                <TextField
                    v-model="copyForm.from"
                    :label="copyForm.scope === 'day' ? t('Copy from the day') : t('Copy from the week of the day')"
                    type="date"
                    required
                    class-name="flex-[0_1_260px]"
                    :error="copyForm.errors.from"
                />
                <PrimaryButton class="mt-8" :disabled="copyForm.processing || form.isDirty">{{
                    copyForm.scope === 'day' ? t('Copy to this day') : t('Copy to this week')
                }}</PrimaryButton>
            </div>
            <p v-if="form.isDirty" class="font-semibold">
                {{ t('Publish the changes on this screen before copying.') }}
            </p>
            <p class="text-[15px] text-ink-soft">
                {{
                    t(
                        'Copies lunch and dinner and publishes them right away. Only fills meals without dishes, nothing is replaced.',
                    )
                }}
            </p>
        </form>

        <p v-if="$page.props.errors.day" role="alert" class="text-danger">{{ $page.props.errors.day }}</p>
        <p v-if="closed" class="rounded-xl border border-line bg-surface p-6">
            {{ t('The restaurant is closed on this day. No one can reserve.') }}
        </p>

        <template v-else-if="!editable">
            <p class="text-ink-soft">{{ t('Past days cannot be changed.') }}</p>
            <ul v-if="dishes.length" class="rounded-xl border border-line bg-surface px-5">
                <li v-for="dish in dishes" :key="dish.id" class="border-b border-line py-4 last:border-0">
                    <div class="font-semibold">{{ dish.name }}</div>
                    <div class="text-ink-soft">{{ dish.description }}</div>
                </li>
            </ul>
            <p v-else>{{ t('This day had no menu.') }}</p>
        </template>

        <form v-else class="flex flex-col gap-4" @submit.prevent="save">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 class="text-lg font-bold">{{ t('Dishes') }}</h2>
                <span class="text-ink-soft">{{ tc(':count meal reserved|:count meals reserved', mealReserved) }}</span>
            </div>
            <p v-if="!form.dishes.length" class="rounded-xl border border-line bg-surface p-6">
                {{ t('No dishes. Without a menu, no one can reserve this meal.') }}
            </p>
            <div
                v-for="(dish, index) in form.dishes"
                :key="dish.key"
                class="flex flex-wrap items-start gap-4 rounded-xl border border-line bg-surface p-4"
            >
                <TextField
                    v-model="dish.name"
                    :label="t('Dish')"
                    required
                    :readonly="dish.reserved > 0"
                    maxlength="120"
                    class-name="flex-[2_1_220px]"
                    :error="errorOf(`dishes.${index}.name`)"
                />
                <TextField
                    v-model="dish.description"
                    :label="t('Description')"
                    maxlength="255"
                    class-name="flex-[3_1_280px]"
                    :error="errorOf(`dishes.${index}.description`)"
                />
                <div class="mt-8 flex min-h-[52px] w-20 flex-col justify-center">
                    <strong class="text-xl leading-none">{{ dish.reserved }}</strong
                    ><span class="text-sm text-ink-soft">{{ tc('reservation|reservations', dish.reserved) }}</span>
                </div>
                <SecondaryButton
                    class="mt-8 min-h-[52px]"
                    :disabled="dish.reserved > 0"
                    :aria-label="dish.name ? t('Remove :name', { name: dish.name }) : t('Remove dish')"
                    @click="form.dishes.splice(index, 1)"
                    >{{ t('Remove') }}</SecondaryButton
                >
            </div>
            <p v-if="form.dishes.some((dish) => dish.reserved > 0)" class="text-[15px] text-ink-soft">
                {{ t('Dishes with reservations cannot be removed or renamed.') }}
            </p>
            <p v-if="form.errors.dishes" role="alert" class="text-danger">{{ form.errors.dishes }}</p>
            <div class="flex flex-wrap items-center gap-3">
                <SecondaryButton class="min-h-[54px]" @click="form.dishes.push(row())">{{
                    t('Add dish')
                }}</SecondaryButton>
                <PrimaryButton :disabled="form.processing || !form.isDirty">{{ t('Publish menu') }}</PrimaryButton>
                <span v-if="form.isDirty" class="font-semibold">{{ t('Unpublished changes') }}</span>
            </div>
        </form>
    </AppLayout>
</template>
