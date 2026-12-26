<script setup lang="ts">
import { router, useForm, usePage } from '@inertiajs/vue3'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'

import PrimaryButton from '../../Components/PrimaryButton.vue'
import SecondaryButton from '../../Components/SecondaryButton.vue'
import AppLayout from '../../Layouts/AppLayout.vue'
import { t } from '../../lib/i18n'
import type { MealKey } from '../../types'

const props = defineProps<{
    meals: { key: MealKey; name: string }[]
    dinnerFrom: string
    served: {
        id: number
        customer: string
        category: string
        meal: string
        time: string
        items: string
        notes: string | null
    } | null
}>()

const page = usePage()
const error = computed(() => page.props.errors.code ?? page.props.errors.reservation ?? page.props.errors.meal)

const mealNow = (): MealKey => {
    const now = new Date()
    const time = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`
    return time >= props.dinnerFrom ? 'dinner' : 'lunch'
}
const expected = ref(mealNow())
const form = useForm({ code: '', meal: expected.value })
watch(expected, (meal) => (form.meal = meal))

const input = ref<HTMLInputElement | null>(null)
const focus = () => input.value?.focus()
let clock: ReturnType<typeof setInterval> | undefined
onMounted(() => {
    focus()
    clock = setInterval(() => (expected.value = mealNow()), 30_000)
})
onBeforeUnmount(() => clearInterval(clock))

const submit = () => {
    if (form.processing || !form.code.trim()) {
        return
    }
    form.post('/admin/entries', {
        preserveScroll: true,
        preserveState: true,
        onStart: () => (form.code = ''),
        onFinish: focus,
    })
}
const undo = (id: number) =>
    router.post(`/admin/reservations/${id}/serving-reversal`, {}, { preserveState: true, onFinish: focus })
</script>

<template>
    <AppLayout :title="t('Entrance')">
        <form
            class="flex max-w-[640px] flex-col gap-5 rounded-xl border border-line bg-surface p-6"
            @submit.prevent="submit"
        >
            <fieldset class="flex flex-col gap-2">
                <legend class="mb-2 font-semibold">{{ t('Meal being served') }}</legend>
                <div class="flex gap-2">
                    <label
                        v-for="meal in meals"
                        :key="meal.key"
                        class="flex min-h-[52px] flex-1 cursor-pointer items-center gap-3 rounded-xl border border-line px-4 font-semibold has-checked:border-leaf has-checked:bg-leaf-tint"
                    >
                        <input
                            v-model="form.meal"
                            type="radio"
                            name="meal"
                            :value="meal.key"
                            class="size-5 accent-leaf"
                            @change="focus"
                        />
                        {{ meal.name }}
                    </label>
                </div>
            </fieldset>
            <div class="flex flex-col gap-2">
                <label for="code" class="font-semibold">{{ t('Code or registration number') }}</label>
                <div class="flex gap-2">
                    <input
                        id="code"
                        ref="input"
                        v-model="form.code"
                        maxlength="50"
                        autocomplete="off"
                        autocapitalize="off"
                        spellcheck="false"
                        aria-describedby="code-help"
                        class="min-h-[60px] w-full min-w-0 rounded-xl border border-line-strong bg-surface px-4 text-2xl font-semibold tabular-nums"
                    />
                    <PrimaryButton>{{ t('Serve') }}</PrimaryButton>
                </div>
                <p id="code-help" class="text-[15px] text-ink-soft">
                    {{ t('Point the reader at the barcode, or type the number and press Enter.') }}
                </p>
            </div>
        </form>
        <div aria-live="assertive" class="max-w-[640px]">
            <p v-if="error" class="rounded-xl border-2 border-danger bg-surface p-6 text-xl font-bold text-danger">
                {{ error }}
            </p>
            <section v-else-if="served" class="flex flex-col gap-3 rounded-xl border-2 border-leaf bg-leaf-tint p-6">
                <p class="font-semibold text-leaf-strong">
                    {{ t('Served: :meal at :time', { meal: served.meal, time: served.time }) }}
                </p>
                <div>
                    <h2 class="text-3xl font-bold">{{ served.customer }}</h2>
                    <p class="text-ink-soft">{{ served.category }}</p>
                </div>
                <p class="text-2xl font-semibold">{{ served.items }}</p>
                <p v-if="served.notes" class="rounded-lg border border-line-strong bg-surface px-4 py-3">
                    <strong>{{ t('Allergies or notes') }}:</strong> {{ served.notes }}
                </p>
                <SecondaryButton class="self-start" @click="undo(served.id)">{{ t('Undo') }}</SecondaryButton>
            </section>
        </div>
    </AppLayout>
</template>
