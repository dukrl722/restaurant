<script setup lang="ts">
import { ref } from 'vue'

import { t } from '../lib/i18n'
import { brl } from '../lib/money'
import PrimaryButton from './PrimaryButton.vue'
import SecondaryButton from './SecondaryButton.vue'

defineProps<{
    title: string
    confirmLabel: string
    amountLabel: string
    amount: number
    balanceLabel: string
    balanceAfter: number
    warning?: string | null
    sending: boolean
}>()
const emit = defineEmits<{ confirm: [] }>()

const dialog = ref<HTMLDialogElement | null>(null)
defineExpose({ open: () => dialog.value?.showModal(), close: () => dialog.value?.close() })
</script>

<template>
    <dialog
        ref="dialog"
        aria-labelledby="confirmation-title"
        class="m-auto w-[min(480px,calc(100%-32px))] rounded-2xl bg-surface p-6 text-ink backdrop:bg-black/50"
    >
        <form class="flex flex-col gap-4" @submit.prevent="emit('confirm')">
            <h2 id="confirmation-title" class="text-[22px] leading-tight font-bold">{{ title }}</h2>
            <slot />
            <div class="flex flex-col gap-1.5 border-t border-line pt-4 tabular-nums">
                <div class="flex justify-between gap-4 text-lg font-bold">
                    <span>{{ amountLabel }}</span><span>{{ brl(amount) }}</span>
                </div>
                <div class="flex justify-between gap-4 text-ink-soft">
                    <span>{{ balanceLabel }}</span><span>{{ brl(balanceAfter) }}</span>
                </div>
            </div>
            <p v-if="warning" class="font-semibold text-danger">{{ warning }}</p>
            <div class="flex flex-wrap justify-end gap-3">
                <SecondaryButton class="min-h-[54px]" :disabled="sending" @click="dialog?.close()">{{
                    t('Back')
                }}</SecondaryButton>
                <PrimaryButton :disabled="sending">{{ confirmLabel }}</PrimaryButton>
            </div>
        </form>
    </dialog>
</template>
