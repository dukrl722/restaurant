<script setup lang="ts">
import { t } from '../lib/i18n'
import type { Dish } from '../types'

defineProps<{ dishes: Dish[]; counts: Record<number, number>; full: boolean }>()
defineEmits<{ change: [dish: Dish, by: number] }>()

const stepper =
    'size-11 rounded-[10px] border border-line-strong bg-surface text-[22px] disabled:border-line disabled:text-line-strong'
</script>

<template>
    <ul class="overflow-hidden rounded-xl border border-line bg-surface">
        <li
            v-for="dish in dishes"
            :key="dish.id"
            class="flex min-h-[84px] flex-wrap items-center justify-between gap-x-4 gap-y-3 border-b border-line px-4.5 py-3.5 last:border-0"
            :class="{ 'bg-leaf-tint': counts[dish.id] > 0 }"
        >
            <div class="flex flex-[1_1_200px] flex-col gap-0.5">
                <span class="text-[17px] font-semibold">{{ dish.name }}</span>
                <span class="text-[15px] text-ink-soft">{{ dish.description }}</span>
            </div>
            <div class="flex items-center gap-1.5">
                <button
                    type="button"
                    :class="stepper"
                    :aria-label="t('Decrease :name', { name: dish.name })"
                    :disabled="!counts[dish.id]"
                    @click="$emit('change', dish, -1)"
                >
                    −
                </button>
                <span aria-live="polite" class="w-8 text-center text-lg font-bold">{{ counts[dish.id] ?? 0 }}</span>
                <button
                    type="button"
                    :class="stepper"
                    :aria-label="t('Increase :name', { name: dish.name })"
                    :disabled="full"
                    @click="$emit('change', dish, 1)"
                >
                    +
                </button>
            </div>
        </li>
    </ul>
</template>
