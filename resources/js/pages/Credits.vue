<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3'
import { computed } from 'vue'

import PrimaryButton from '../Components/PrimaryButton.vue'
import SecondaryButton from '../Components/SecondaryButton.vue'
import TextField from '../Components/TextField.vue'
import AppLayout from '../Layouts/AppLayout.vue'
import { t } from '../lib/i18n'
import { brl } from '../lib/money'
import type { CreditRequest } from '../types'

const props = defineProps<{ instructions: string | null; requests: CreditRequest[] }>()

const pending = computed(() => props.requests.find((item) => item.status === 'pending'))
const closed = computed(() => props.requests.filter((item) => item.status !== 'pending'))
const form = useForm({ amount: '' })
const send = () => form.post('/creditos', { preserveScroll: true, onSuccess: () => form.reset() })
const cancel = (request: CreditRequest) => {
    if (
        globalThis.confirm(
            t('Cancel this request? If you have already paid, do not cancel: wait for the confirmation.'),
        )
    ) {
        router.post(`/creditos/${request.id}/cancelamento`, {}, { preserveScroll: true })
    }
}
</script>

<template>
    <AppLayout :title="t('Credits')">
        <p
            v-if="$page.props.errors.request"
            role="alert"
            class="rounded-xl border border-danger bg-surface px-4 py-3 font-semibold text-danger"
        >
            {{ $page.props.errors.request }}
        </p>
        <div class="flex max-w-[620px] flex-col gap-7">
            <section v-if="pending" class="flex flex-col gap-4 rounded-xl border border-line bg-surface p-6">
                <h2 class="text-lg font-bold">
                    {{ t('Your request for :amount is awaiting confirmation', { amount: brl(pending.amount) }) }}
                </h2>
                <div>
                    <h3 class="font-semibold">{{ t('How to pay') }}</h3>
                    <p class="break-words whitespace-pre-line">
                        {{ instructions ?? t('Arrange the payment with the restaurant administration.') }}
                    </p>
                </div>
                <p class="text-ink-soft">
                    {{
                        t(
                            'The balance is added after the restaurant checks the payment. You will get an email when that happens.',
                        )
                    }}
                </p>
                <SecondaryButton class="self-start" @click="cancel(pending)">{{ t('Cancel request') }}</SecondaryButton>
            </section>
            <form
                v-else
                class="flex flex-col gap-5 rounded-xl border border-line bg-surface p-6"
                @submit.prevent="send"
            >
                <h2 class="text-lg font-bold">{{ t('Add credits') }}</h2>
                <TextField
                    v-model="form.amount"
                    :label="t('How much do you want to add? (R$)')"
                    inputmode="decimal"
                    required
                    autocomplete="off"
                    :error="form.errors.amount"
                />
                <p class="text-ink-soft">{{ t('On the next screen, you will see how to pay.') }}</p>
                <PrimaryButton class="self-start" :disabled="form.processing">{{ t('Request credits') }}</PrimaryButton>
            </form>

            <section v-if="closed.length" class="rounded-xl border border-line bg-surface px-6 pt-6 pb-2">
                <h2 class="text-lg font-bold">{{ t('Previous requests') }}</h2>
                <ul>
                    <li v-for="item in closed" :key="item.id" class="border-b border-line py-3 last:border-0">
                        <div class="flex justify-between gap-4 font-semibold">
                            <span>{{ brl(item.amount) }}</span
                            ><span
                                :class="{
                                    'text-danger': item.status === 'rejected',
                                    'text-link': item.status === 'approved',
                                }"
                                >{{ item.status === 'cancelled' ? t('Cancelled by you') : item.statusLabel }}</span
                            >
                        </div>
                        <div class="text-[15px] text-ink-soft">{{ item.date }}</div>
                        <p v-if="item.reason" class="break-words">
                            {{ t('Reason: :reason', { reason: item.reason }) }}
                        </p>
                    </li>
                </ul>
            </section>
        </div>
    </AppLayout>
</template>
