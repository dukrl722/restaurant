<script setup lang="ts">
import type { Slot } from '../types'

defineProps<{ slots: Slot[]; selected?: string }>()
defineEmits<{ select: [time: string] }>()
</script>

<template>
    <div class="grid grid-cols-[repeat(auto-fill,minmax(120px,1fr))] gap-2">
        <button
            v-for="item in slots"
            :key="item.time"
            type="button"
            :disabled="!item.left"
            :aria-pressed="item.time === selected"
            class="flex min-h-[60px] flex-col items-center justify-center p-1.5"
            :class="
                item.left
                    ? 'rounded-xl border border-line bg-white aria-pressed:border-leaf aria-pressed:bg-leaf aria-pressed:text-white'
                    : 'rounded-xl bg-[#e4e9e6] text-ink-soft'
            "
            @click="$emit('select', item.time)"
        >
            <span class="text-[17px] font-semibold">{{ item.time }}</span>
            <span class="text-[13px]">{{
                item.left ? `${item.left} ${item.left === 1 ? 'vaga' : 'vagas'}` : 'Lotado'
            }}</span>
        </button>
    </div>
</template>
