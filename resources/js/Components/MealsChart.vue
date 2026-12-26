<script setup lang="ts">
import { computed, ref } from 'vue'

import { t, tc } from '../lib/i18n'
import { brl, number } from '../lib/money'
import type { SalesPoint } from '../types'

const props = defineProps<{ series: SalesPoint[] }>()

const active = ref<SalesPoint | null>(null)
const total = (item: SalesPoint) => item.lunch + item.dinner

const ticks = computed(() => {
    const max = Math.max(...props.series.map(total), 1)
    const power = 10 ** Math.floor(Math.log10(max / 4 || 1))
    const step = Math.max(1, [1, 2, 5].map((n) => n * power).find((n) => n * 4 >= max) ?? 10 * power)
    const count = Math.ceil(max / step)
    return Array.from({ length: count + 1 }, (_, i) => i * step)
})
const top = computed(() => ticks.value.at(-1) ?? 1)
const height = (value: number) => `${(value / top.value) * 100}%`
const labelEvery = computed(() => Math.ceil(props.series.length / 8))
const describe = (item: SalesPoint) =>
    tc(
        ':label: :count meal, :lunch lunch and :dinner dinner, :revenue|:label: :count meals, :lunch lunch and :dinner dinner, :revenue',
        total(item),
        { label: item.label, lunch: item.lunch, dinner: item.dinner, revenue: brl(item.revenue) },
    )
</script>

<template>
    <div class="flex flex-col gap-4">
        <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-2">
            <ul class="flex gap-4 text-[15px]" :aria-label="t('Legend')">
                <li class="flex items-center gap-2"><span class="size-3 rounded-[3px] bg-lunch" />{{ t('Lunch') }}</li>
                <li class="flex items-center gap-2">
                    <span class="size-3 rounded-[3px] bg-dinner" />{{ t('Dinner') }}
                </li>
            </ul>
            <p class="min-h-6 text-[15px] text-ink-soft">
                <template v-if="active"
                    ><strong class="text-ink">{{
                        tc(':count meal|:count meals', total(active), { count: number(total(active)) })
                    }}</strong>
                    {{
                        t('for :label (:lunch lunch, :dinner dinner), :revenue', {
                            label: active.label,
                            lunch: number(active.lunch),
                            dinner: number(active.dinner),
                            revenue: brl(active.revenue),
                        })
                    }}</template
                >
                <template v-else>{{ t('Select a bar to see the details') }}</template>
            </p>
        </div>
        <div class="flex gap-3" @mouseleave="active = null">
            <div
                class="relative h-[220px] w-8 flex-none text-right text-[13px] text-ink-soft tabular-nums"
                aria-hidden="true"
            >
                <span
                    v-for="tick in ticks"
                    :key="tick"
                    class="absolute right-0 translate-y-1/2"
                    :style="{ bottom: height(tick) }"
                    >{{ number(tick) }}</span
                >
            </div>
            <div class="min-w-0 flex-1">
                <div class="relative h-[220px]">
                    <div
                        v-for="tick in ticks"
                        :key="tick"
                        class="absolute inset-x-0 h-px"
                        :class="tick ? 'bg-ground' : 'bg-line'"
                        :style="{ bottom: height(tick) }"
                    />
                    <div class="absolute inset-0 flex">
                        <div
                            v-for="item in series"
                            :key="item.key"
                            tabindex="0"
                            role="img"
                            :aria-label="describe(item)"
                            class="flex h-full min-w-0 flex-1 flex-col items-center justify-end px-px"
                            :class="{ 'bg-ground': active?.key === item.key }"
                            @mouseenter="active = item"
                            @focus="active = item"
                        >
                            <div
                                v-if="item.dinner"
                                class="w-full max-w-6 rounded-t-[4px] bg-dinner"
                                :style="{ height: height(item.dinner) }"
                            />
                            <div
                                v-if="item.lunch"
                                class="w-full max-w-6 bg-lunch"
                                :class="item.dinner ? 'border-t-2 border-surface' : 'rounded-t-[4px]'"
                                :style="{ height: height(item.lunch) }"
                            />
                        </div>
                    </div>
                </div>
                <div class="flex pt-2 text-[13px] text-ink-soft tabular-nums" aria-hidden="true">
                    <div v-for="(item, index) in series" :key="item.key" class="flex min-w-0 flex-1 justify-center">
                        <span
                            v-if="index % labelEvery === 0"
                            class="whitespace-nowrap"
                            :class="{ 'max-sm:hidden': series.length > 12 && index % (labelEvery * 2) !== 0 }"
                            >{{ item.short }}</span
                        >
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
