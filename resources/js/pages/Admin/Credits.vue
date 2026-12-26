<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { ref } from 'vue'

import Pagination from '../../Components/Pagination.vue'
import PrimaryButton from '../../Components/PrimaryButton.vue'
import SecondaryButton from '../../Components/SecondaryButton.vue'
import TextField from '../../Components/TextField.vue'
import AppLayout from '../../Layouts/AppLayout.vue'
import { t } from '../../lib/i18n'
import { brl } from '../../lib/money'
import type { CreditRequest, Paginated } from '../../types'

interface AdminCreditRequest extends CreditRequest {
    customer: string
    email: string
    decider: string | null
}

const props = defineProps<{
    instructions: string | null
    pending: AdminCreditRequest[]
    closed: Paginated<AdminCreditRequest>
}>()

const base = '/administracao/creditos'
const settings = useForm({ instructions: props.instructions ?? '' })
const saveSettings = () => settings.put(`${base}/instrucoes`, { preserveScroll: true, preserveState: true })

const dialog = ref<HTMLDialogElement | null>(null)
const target = ref<(AdminCreditRequest & { approve: boolean }) | null>(null)
const form = useForm({ reason: '' })
const ask = (item: AdminCreditRequest, approve: boolean) => {
    form.reset()
    form.clearErrors()
    target.value = { ...item, approve }
    dialog.value?.showModal()
}
const decide = () => {
    if (!target.value) {
        return
    }
    form.post(`${base}/${target.value.id}/${target.value.approve ? 'confirmacao' : 'recusa'}`, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => dialog.value?.close(),
        onError: (errors) => errors.request && dialog.value?.close(),
    })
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

        <section class="flex flex-col gap-3">
            <h2 class="text-[22px] font-bold">{{ t('Awaiting confirmation') }}</h2>
            <p v-if="!pending.length" class="rounded-xl border border-line bg-surface p-6">
                {{ t('No requests waiting.') }}
            </p>
            <ul v-else class="flex flex-col gap-3">
                <li
                    v-for="item in pending"
                    :key="item.id"
                    class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-line bg-surface p-5"
                >
                    <div class="min-w-0">
                        <p class="text-xl font-bold">{{ brl(item.amount) }}</p>
                        <p class="font-semibold">{{ item.customer }}</p>
                        <p class="text-[15px] break-words text-ink-soft">
                            {{
                                t(':email, request no. :id, :date', { email: item.email, id: item.id, date: item.date })
                            }}
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <SecondaryButton
                            :aria-label="t('Reject the request from :name', { name: item.customer })"
                            @click="ask(item, false)"
                            >{{ t('Reject') }}</SecondaryButton
                        >
                        <button
                            type="button"
                            :aria-label="t('Confirm payment from :name', { name: item.customer })"
                            class="min-h-11 rounded-[10px] bg-leaf px-5 font-bold text-white hover:bg-leaf-dark"
                            @click="ask(item, true)"
                        >
                            {{ t('Confirm payment') }}
                        </button>
                    </div>
                </li>
            </ul>
        </section>

        <form
            class="flex max-w-[620px] flex-col gap-4 rounded-xl border border-line bg-surface p-6"
            @submit.prevent="saveSettings"
        >
            <div>
                <h2 class="text-lg font-bold">
                    <label for="instructions">{{ t('How the customer should pay') }}</label>
                </h2>
                <p class="text-ink-soft">
                    {{
                        t(
                            'Shown to the customer after the request. Include the Pix key and the name of the recipient, or where to pay.',
                        )
                    }}
                </p>
            </div>
            <textarea
                id="instructions"
                v-model="settings.instructions"
                rows="4"
                maxlength="1000"
                class="w-full rounded-xl border border-line-strong bg-surface px-4 py-3"
            />
            <p v-if="settings.errors.instructions" role="alert" class="text-danger">
                {{ settings.errors.instructions }}
            </p>
            <PrimaryButton class="self-start" :disabled="settings.processing || !settings.isDirty">{{
                t('Save instructions')
            }}</PrimaryButton>
        </form>

        <section v-if="closed.data.length" class="flex flex-col gap-3">
            <h2 class="text-[22px] font-bold">{{ t('Closed requests') }}</h2>
            <div class="relative overflow-x-auto rounded-xl border border-line bg-surface">
                <table class="w-full min-w-[720px] text-left">
                    <thead class="border-b border-line text-sm text-ink-soft">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ t('Request') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ t('Customer') }}</th>
                            <th scope="col" class="px-5 py-3 text-right font-semibold">{{ t('Amount') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ t('Status') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ t('Decided by') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="item in closed.data"
                            :key="item.id"
                            class="border-b border-line align-top last:border-0"
                        >
                            <td class="px-5 py-3 whitespace-nowrap">
                                {{ t('No. :id', { id: item.id }) }}
                                <div class="text-[15px] text-ink-soft">{{ item.date }}</div>
                            </td>
                            <th scope="row" class="px-5 py-3 font-semibold">{{ item.customer }}</th>
                            <td class="px-5 py-3 text-right whitespace-nowrap tabular-nums">{{ brl(item.amount) }}</td>
                            <td class="px-5 py-3">
                                {{ item.statusLabel }}
                                <div v-if="item.reason" class="text-[15px] text-ink-soft">{{ item.reason }}</div>
                            </td>
                            <td class="px-5 py-3">{{ item.decider }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <Pagination :page="closed" />
        </section>

        <dialog
            ref="dialog"
            aria-labelledby="decide-title"
            class="m-auto w-[min(480px,calc(100%-32px))] rounded-2xl bg-surface p-6 text-ink backdrop:bg-black/50"
        >
            <form v-if="target" class="flex flex-col gap-4" @submit.prevent="decide">
                <h2 id="decide-title" class="text-[22px] leading-tight font-bold">
                    {{
                        target.approve
                            ? t('Did you receive :amount from :name?', {
                                  amount: brl(target.amount),
                                  name: target.customer,
                              })
                            : t('Reject the request from :name?', { name: target.customer })
                    }}
                </h2>
                <p v-if="target.approve" class="text-ink-soft">
                    {{
                        t(
                            'Check your statement before confirming. The amount is added to the balance right away, and the customer gets an email.',
                        )
                    }}
                </p>
                <TextField
                    v-else
                    v-model="form.reason"
                    :label="t('Reason (the customer will see it)')"
                    required
                    maxlength="255"
                    autofocus
                    :error="form.errors.reason"
                />
                <div class="flex flex-wrap justify-end gap-3">
                    <SecondaryButton class="min-h-[54px]" @click="dialog?.close()">{{ t('Back') }}</SecondaryButton>
                    <PrimaryButton :disabled="form.processing">{{
                        target.approve ? t('Yes, add credits') : t('Reject request')
                    }}</PrimaryButton>
                </div>
            </form>
        </dialog>
    </AppLayout>
</template>
