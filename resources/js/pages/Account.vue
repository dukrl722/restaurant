<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'

import PrimaryButton from '../Components/PrimaryButton.vue'
import TextField from '../Components/TextField.vue'
import AppLayout from '../Layouts/AppLayout.vue'
import { useUser } from '../lib/auth'
import { t, tc } from '../lib/i18n'
import { brl } from '../lib/money'

const props = defineProps<{
    name: string
    email: string
    category: string | null
    registration: string | null
    alerts: {
        low_balance_alert: boolean
        deadline_reminder: boolean
        low_balance_cents: number
        reminder_hours: number
    } | null
}>()

const isAdmin = useUser().value.role === 'admin'
const form = useForm({ current_password: '', password: '', password_confirmation: '' })
const submit = () =>
    form.put('/account/password', { preserveScroll: true, preserveState: 'errors', onError: () => form.reset() })

const alertsForm = useForm({
    low_balance_alert: props.alerts?.low_balance_alert ?? false,
    deadline_reminder: props.alerts?.deadline_reminder ?? false,
})
const saveAlerts = () => alertsForm.put('/account/alerts', { preserveScroll: true, preserveState: true })
</script>

<template>
    <AppLayout :title="t('My account')">
        <div class="flex max-w-[560px] flex-col gap-7">
            <section class="flex flex-col gap-1 rounded-xl border border-line bg-surface p-6">
                <h2 class="text-lg font-bold">{{ name }}</h2>
                <p class="break-words text-ink-soft">{{ email }}</p>
                <p v-if="category">{{ t('Category: :category', { category }) }}</p>
                <p v-if="registration">{{ t('Registration number: :number', { number: registration }) }}</p>
                <p v-if="!isAdmin" class="mt-2 text-[15px] text-ink-soft">
                    {{ t('To correct your details, contact the administration.') }}
                </p>
            </section>
            <form
                v-if="alerts"
                class="flex flex-col gap-5 rounded-xl border border-line bg-surface p-6"
                @submit.prevent="saveAlerts"
            >
                <h2 class="text-lg font-bold">{{ t('Email alerts') }}</h2>
                <label v-if="alerts.low_balance_cents" class="flex cursor-pointer items-start gap-3">
                    <input
                        v-model="alertsForm.low_balance_alert"
                        type="checkbox"
                        class="mt-1 size-5 flex-none accent-leaf"
                    />
                    <span
                        ><span class="block font-semibold">{{ t('Low balance') }}</span
                        ><span class="text-[15px] text-ink-soft">{{
                            t('When a reservation leaves your balance below :amount.', {
                                amount: brl(alerts.low_balance_cents),
                            })
                        }}</span></span
                    >
                </label>
                <label class="flex cursor-pointer items-start gap-3">
                    <input
                        v-model="alertsForm.deadline_reminder"
                        type="checkbox"
                        class="mt-1 size-5 flex-none accent-leaf"
                    />
                    <span
                        ><span class="block font-semibold">{{ t('Deadline reminder') }}</span
                        ><span class="text-[15px] text-ink-soft">{{
                            tc(
                                ':count hour before the deadline, on days with a menu, if you have not reserved yet.|:count hours before the deadline, on days with a menu, if you have not reserved yet.',
                                alerts.reminder_hours,
                            )
                        }}</span></span
                    >
                </label>
                <PrimaryButton class="self-start" :disabled="alertsForm.processing || !alertsForm.isDirty">{{
                    t('Save alerts')
                }}</PrimaryButton>
            </form>
            <form class="flex flex-col gap-5 rounded-xl border border-line bg-surface p-6" @submit.prevent="submit">
                <h2 class="text-lg font-bold">{{ t('Change password') }}</h2>
                <input type="text" autocomplete="username" :value="email" readonly hidden />
                <TextField
                    v-model="form.current_password"
                    :label="t('Current password')"
                    type="password"
                    autocomplete="current-password"
                    required
                    :error="form.errors.current_password"
                />
                <TextField
                    v-model="form.password"
                    :label="t('New password (at least 8 characters)')"
                    type="password"
                    autocomplete="new-password"
                    minlength="8"
                    required
                    :error="form.errors.password"
                />
                <TextField
                    v-model="form.password_confirmation"
                    :label="t('Repeat the new password')"
                    type="password"
                    autocomplete="new-password"
                    required
                />
                <PrimaryButton class="self-start" :disabled="form.processing">{{ t('Save password') }}</PrimaryButton>
            </form>
        </div>
    </AppLayout>
</template>
