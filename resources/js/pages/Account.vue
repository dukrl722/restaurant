<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'

import PrimaryButton from '../Components/PrimaryButton.vue'
import TextField from '../Components/TextField.vue'
import AppLayout from '../Layouts/AppLayout.vue'
import { useUser } from '../lib/auth'
import { brl } from '../lib/money'

const props = defineProps<{
    name: string
    email: string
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
    form.put('/minha-conta/senha', { preserveScroll: true, preserveState: 'errors', onError: () => form.reset() })

const alertsForm = useForm({
    low_balance_alert: props.alerts?.low_balance_alert ?? false,
    deadline_reminder: props.alerts?.deadline_reminder ?? false,
})
const saveAlerts = () => alertsForm.put('/minha-conta/avisos', { preserveScroll: true, preserveState: true })
</script>

<template>
    <AppLayout title="Minha conta">
        <div class="flex max-w-[560px] flex-col gap-7">
            <section class="flex flex-col gap-1 rounded-xl border border-line bg-white p-6">
                <h2 class="text-lg font-bold">{{ name }}</h2>
                <p class="break-words text-ink-soft">{{ email }}</p>
                <p v-if="!isAdmin" class="mt-2 text-[15px] text-ink-soft">
                    Para corrigir nome ou e-mail, fale com a administração.
                </p>
            </section>
            <form
                v-if="alerts"
                class="flex flex-col gap-5 rounded-xl border border-line bg-white p-6"
                @submit.prevent="saveAlerts"
            >
                <h2 class="text-lg font-bold">Avisos por e-mail</h2>
                <label v-if="alerts.low_balance_cents" class="flex cursor-pointer items-start gap-3">
                    <input
                        v-model="alertsForm.low_balance_alert"
                        type="checkbox"
                        class="mt-1 size-5 flex-none accent-leaf"
                    />
                    <span
                        ><span class="block font-semibold">Saldo baixo</span
                        ><span class="text-[15px] text-ink-soft"
                            >Quando uma reserva deixar o saldo abaixo de {{ brl(alerts.low_balance_cents) }}.</span
                        ></span
                    >
                </label>
                <label class="flex cursor-pointer items-start gap-3">
                    <input
                        v-model="alertsForm.deadline_reminder"
                        type="checkbox"
                        class="mt-1 size-5 flex-none accent-leaf"
                    />
                    <span
                        ><span class="block font-semibold">Lembrete do prazo</span
                        ><span class="text-[15px] text-ink-soft"
                            >{{ alerts.reminder_hours }} {{ alerts.reminder_hours === 1 ? 'hora' : 'horas' }} antes do
                            limite, nos dias com cardápio, se você ainda não reservou.</span
                        ></span
                    >
                </label>
                <PrimaryButton class="self-start" :disabled="alertsForm.processing || !alertsForm.isDirty"
                    >Salvar avisos</PrimaryButton
                >
            </form>
            <form class="flex flex-col gap-5 rounded-xl border border-line bg-white p-6" @submit.prevent="submit">
                <h2 class="text-lg font-bold">Trocar senha</h2>
                <input type="text" autocomplete="username" :value="email" readonly hidden />
                <TextField
                    v-model="form.current_password"
                    label="Senha atual"
                    type="password"
                    autocomplete="current-password"
                    required
                    :error="form.errors.current_password"
                />
                <TextField
                    v-model="form.password"
                    label="Nova senha (pelo menos 8 caracteres)"
                    type="password"
                    autocomplete="new-password"
                    minlength="8"
                    required
                    :error="form.errors.password"
                />
                <TextField
                    v-model="form.password_confirmation"
                    label="Repita a nova senha"
                    type="password"
                    autocomplete="new-password"
                    required
                />
                <PrimaryButton class="self-start" :disabled="form.processing">Salvar senha</PrimaryButton>
            </form>
        </div>
    </AppLayout>
</template>
