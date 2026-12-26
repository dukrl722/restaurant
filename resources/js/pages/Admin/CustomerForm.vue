<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3'
import { computed } from 'vue'

import BalanceTable from '../../Components/BalanceTable.vue'
import PrimaryButton from '../../Components/PrimaryButton.vue'
import SecondaryButton from '../../Components/SecondaryButton.vue'
import TextField from '../../Components/TextField.vue'
import AppLayout from '../../Layouts/AppLayout.vue'
import { t } from '../../lib/i18n'
import { brl } from '../../lib/money'
import type { BalanceEntry, Category, CategoryKey } from '../../types'

const props = defineProps<{
    customer: {
        id: number
        name: string
        email: string
        active: boolean
        category: CategoryKey
        registration: string | null
        balance: number
    } | null
    categories: Category[]
    paymentMethods?: { value: string; name: string }[]
    entries?: BalanceEntry[]
}>()

const base = '/admin/customers'
const customerUrl = `${base}/${props.customer?.id}`
const form = useForm({
    name: props.customer?.name ?? '',
    email: props.customer?.email ?? '',
    category: props.customer?.category ?? '',
    registration: props.customer?.registration ?? '',
})
const save = () => (props.customer ? form.put(customerUrl) : form.post(base))

const balance = useForm({ operation: 'add', amount: '', payment_method: '', reason: '' })
const balanceErrors = computed<Record<string, string | undefined>>(() => balance.errors)
const saveBalance = () =>
    balance.post(`${customerUrl}/balance-entries`, { preserveScroll: true, onSuccess: () => balance.reset() })
</script>

<template>
    <AppLayout :title="customer ? t('Edit customer') : t('Add customer')">
        <form
            class="flex max-w-[560px] flex-col gap-6 rounded-xl border border-line bg-surface p-6"
            @submit.prevent="save"
        >
            <TextField
                v-model="form.name"
                :label="t('Name')"
                required
                maxlength="255"
                autocomplete="off"
                :error="form.errors.name"
            />
            <TextField
                v-model="form.email"
                :label="t('Email')"
                type="email"
                required
                maxlength="255"
                autocomplete="off"
                :error="form.errors.email"
            />
            <div class="flex flex-col gap-2">
                <label for="category" class="font-semibold">{{ t('Category') }}</label>
                <select
                    id="category"
                    v-model="form.category"
                    required
                    aria-describedby="category-help"
                    class="min-h-[52px] rounded-xl border border-line-strong bg-surface px-3 text-[17px]"
                >
                    <option value="" disabled>{{ t('Choose') }}</option>
                    <option v-for="item in categories" :key="item.value" :value="item.value">{{ item.name }}</option>
                </select>
                <p id="category-help" class="text-[15px] text-ink-soft">
                    {{ t('It sets the price of new reservations. Existing ones keep their price.') }}
                </p>
                <p v-if="form.errors.category" role="alert" class="text-danger">{{ form.errors.category }}</p>
            </div>
            <TextField
                v-model="form.registration"
                :label="form.category === 'visitor' ? t('Registration number (optional)') : t('Registration number')"
                :required="form.category !== 'visitor'"
                maxlength="30"
                autocomplete="off"
                :error="form.errors.registration"
            />
            <p v-if="!customer" class="text-ink-soft">
                {{ t('The customer gets an email to choose their own password. The link is valid for 7 days.') }}
            </p>
            <div class="flex flex-wrap items-center gap-4">
                <PrimaryButton :disabled="form.processing">{{
                    customer ? t('Save') : t('Add and send invitation')
                }}</PrimaryButton>
                <Link :href="base" class="flex min-h-11 items-center font-semibold text-link">{{ t('Back') }}</Link>
            </div>
        </form>

        <section v-if="customer" id="balance" class="flex flex-col gap-4 rounded-xl border border-line bg-surface p-6">
            <h2 class="text-lg font-bold">{{ t('Balance: :amount', { amount: brl(customer.balance) }) }}</h2>
            <form class="flex flex-wrap items-start gap-4" @submit.prevent="saveBalance">
                <div class="flex flex-[0_1_180px] flex-col gap-2">
                    <label for="operation" class="font-semibold">{{ t('Operation') }}</label>
                    <select
                        id="operation"
                        v-model="balance.operation"
                        class="min-h-[52px] rounded-xl border border-line-strong bg-surface px-3 text-[17px]"
                    >
                        <option value="add">{{ t('Add') }}</option>
                        <option value="remove">{{ t('Withdraw') }}</option>
                    </select>
                </div>
                <TextField
                    v-model="balance.amount"
                    :label="t('Amount (R$)')"
                    inputmode="decimal"
                    required
                    class-name="flex-[0_1_160px]"
                    :error="balanceErrors.amount ?? balanceErrors.balance"
                />
                <div class="flex flex-[0_1_200px] flex-col gap-2">
                    <label for="payment-method" class="font-semibold">{{
                        balance.operation === 'add' ? t('Payment method') : t('Returned by')
                    }}</label>
                    <select
                        id="payment-method"
                        v-model="balance.payment_method"
                        required
                        aria-describedby="payment-help"
                        class="min-h-[52px] rounded-xl border border-line-strong bg-surface px-3 text-[17px]"
                    >
                        <option value="" disabled>{{ t('Choose') }}</option>
                        <option v-for="item in paymentMethods" :key="item.value" :value="item.value">
                            {{ item.name }}
                        </option>
                    </select>
                    <p v-if="balance.errors.payment_method" role="alert" class="text-danger">
                        {{ balance.errors.payment_method }}
                    </p>
                </div>
                <TextField
                    v-model="balance.reason"
                    :label="balance.operation === 'add' ? t('Note (optional)') : t('Reason')"
                    :required="balance.operation === 'remove'"
                    maxlength="255"
                    class-name="flex-[1_1_240px]"
                    :error="balance.errors.reason"
                />
                <PrimaryButton class="mt-8" :disabled="balance.processing">{{
                    balance.operation === 'add' ? t('Add credits') : t('Withdraw credits')
                }}</PrimaryButton>
            </form>
            <p id="payment-help" class="text-[15px] text-ink-soft">
                {{
                    balance.operation === 'add'
                        ? t('Use “No payment” for credits given for free, such as a grant.')
                        : t(
                              'To correct a wrong entry, choose the same payment method it had, so that the cash adds up.',
                          )
                }}
            </p>
            <template v-if="entries?.length">
                <h3 class="font-semibold">{{ t('Latest entries') }}</h3>
                <BalanceTable :entries="entries" />
            </template>
        </section>

        <section v-if="customer" class="flex max-w-[560px] flex-col gap-4 rounded-xl border border-line bg-surface p-6">
            <h2 class="text-lg font-bold">{{ t('Access') }}</h2>
            <p>
                {{
                    customer.active
                        ? t('This customer can sign in.')
                        : t('This customer is deactivated and cannot sign in.')
                }}
            </p>
            <div class="flex flex-wrap gap-3">
                <SecondaryButton v-if="customer.active" @click="router.post(`${customerUrl}/invitation`)">{{
                    t('Resend invitation')
                }}</SecondaryButton>
                <SecondaryButton
                    @click="router.post(`${customerUrl}/${customer.active ? 'deactivation' : 'reactivation'}`)"
                >
                    {{ customer.active ? t('Deactivate access') : t('Reactivate access') }}
                </SecondaryButton>
            </div>
        </section>
    </AppLayout>
</template>
