<script setup lang="ts">
import { computed, ref, useId } from 'vue'

import { t } from '../lib/i18n'

defineOptions({ inheritAttrs: false })
const { type = 'text' } = defineProps<{ label: string; type?: string; error?: string; className?: string }>()
const model = defineModel<string>({ default: '' })

const id = useId()
const revealed = ref(false)
const isPassword = computed(() => type === 'password')
</script>

<template>
    <div class="flex min-w-0 flex-col gap-2" :class="className">
        <label :for="id" class="font-semibold">{{ label }}</label>
        <div class="relative">
            <input
                :id="id"
                v-model="model"
                v-bind="$attrs"
                :type="isPassword && revealed ? 'text' : type"
                :aria-invalid="Boolean(error)"
                :aria-describedby="error ? `${id}-error` : undefined"
                class="min-h-[52px] w-full rounded-xl border bg-surface px-4 text-[17px]"
                :class="[error ? 'border-danger' : 'border-line-strong', { 'pr-24': isPassword }]"
            />
            <button
                v-if="isPassword"
                type="button"
                :aria-label="revealed ? t('Hide password') : t('Show password')"
                class="absolute top-1 right-1 min-h-11 rounded-lg px-3 text-[15px] font-semibold text-link"
                @click="revealed = !revealed"
            >
                {{ revealed ? t('Hide') : t('Show') }}
            </button>
        </div>
        <p v-if="error" :id="`${id}-error`" role="alert" class="text-danger">{{ error }}</p>
    </div>
</template>
