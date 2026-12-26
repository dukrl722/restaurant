<script setup lang="ts">
import type { Dish } from '../types'

defineProps<{ dishes: Dish[] }>()
const selected = defineModel<number | null>({ required: true })
</script>

<template>
    <div class="overflow-hidden rounded-xl border border-line bg-surface">
        <label
            v-for="dish in dishes"
            :key="dish.id"
            class="flex min-h-[76px] cursor-pointer items-center gap-4 border-b border-line px-4.5 py-3.5 last:border-0 has-checked:bg-leaf-tint"
        >
            <input v-model="selected" type="radio" name="dish" :value="dish.id" class="size-5 flex-none accent-leaf" />
            <span class="flex flex-col gap-0.5">
                <span class="text-[17px] font-semibold">{{ dish.name }}</span>
                <span v-if="dish.description" class="text-[15px] text-ink-soft">{{ dish.description }}</span>
            </span>
        </label>
    </div>
</template>
