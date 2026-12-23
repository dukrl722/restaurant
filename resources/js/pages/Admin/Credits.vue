<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { ref } from 'vue'

import Pagination from '../../Components/Pagination.vue'
import PrimaryButton from '../../Components/PrimaryButton.vue'
import SecondaryButton from '../../Components/SecondaryButton.vue'
import TextField from '../../Components/TextField.vue'
import AppLayout from '../../Layouts/AppLayout.vue'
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
    <AppLayout title="Créditos">
        <p
            v-if="$page.props.errors.request"
            role="alert"
            class="rounded-xl border border-danger bg-white px-4 py-3 font-semibold text-danger"
        >
            {{ $page.props.errors.request }}
        </p>

        <section class="flex flex-col gap-3">
            <h2 class="text-[22px] font-bold">Aguardando confirmação</h2>
            <p v-if="!pending.length" class="rounded-xl border border-line bg-white p-6">Nenhum pedido aguardando.</p>
            <ul v-else class="flex flex-col gap-3">
                <li
                    v-for="item in pending"
                    :key="item.id"
                    class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-line bg-white p-5"
                >
                    <div class="min-w-0">
                        <p class="text-xl font-bold">{{ brl(item.amount) }}</p>
                        <p class="font-semibold">{{ item.customer }}</p>
                        <p class="text-[15px] break-words text-ink-soft">
                            {{ item.email }}, pedido nº {{ item.id }}, {{ item.date }}
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <SecondaryButton :aria-label="`Recusar pedido de ${item.customer}`" @click="ask(item, false)"
                            >Recusar</SecondaryButton
                        >
                        <button
                            type="button"
                            :aria-label="`Confirmar pagamento de ${item.customer}`"
                            class="min-h-11 rounded-[10px] bg-leaf px-5 font-bold text-white hover:bg-leaf-dark"
                            @click="ask(item, true)"
                        >
                            Confirmar pagamento
                        </button>
                    </div>
                </li>
            </ul>
        </section>

        <form
            class="flex max-w-[620px] flex-col gap-4 rounded-xl border border-line bg-white p-6"
            @submit.prevent="saveSettings"
        >
            <div>
                <h2 class="text-lg font-bold"><label for="instructions">Como o cliente deve pagar</label></h2>
                <p class="text-ink-soft">
                    Aparece para o cliente depois do pedido. Inclua a chave Pix e o nome de quem recebe, ou onde pagar.
                </p>
            </div>
            <textarea
                id="instructions"
                v-model="settings.instructions"
                rows="4"
                maxlength="1000"
                class="w-full rounded-xl border border-line-strong bg-white px-4 py-3"
            />
            <p v-if="settings.errors.instructions" role="alert" class="text-danger">
                {{ settings.errors.instructions }}
            </p>
            <PrimaryButton class="self-start" :disabled="settings.processing || !settings.isDirty"
                >Salvar instruções</PrimaryButton
            >
        </form>

        <section v-if="closed.data.length" class="flex flex-col gap-3">
            <h2 class="text-[22px] font-bold">Encerrados</h2>
            <div class="relative overflow-x-auto rounded-xl border border-line bg-white">
                <table class="w-full min-w-[720px] text-left">
                    <thead class="border-b border-line text-sm text-ink-soft">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-semibold">Pedido</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Cliente</th>
                            <th scope="col" class="px-5 py-3 text-right font-semibold">Valor</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Situação</th>
                            <th scope="col" class="px-5 py-3 font-semibold">Quem decidiu</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="item in closed.data"
                            :key="item.id"
                            class="border-b border-line align-top last:border-0"
                        >
                            <td class="px-5 py-3 whitespace-nowrap">
                                nº {{ item.id }}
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
            class="m-auto w-[min(480px,calc(100%-32px))] rounded-2xl p-6 text-ink backdrop:bg-black/50"
        >
            <form v-if="target" class="flex flex-col gap-4" @submit.prevent="decide">
                <h2 id="decide-title" class="text-[22px] leading-tight font-bold">
                    {{
                        target.approve
                            ? `Você recebeu ${brl(target.amount)} de ${target.customer}?`
                            : `Recusar o pedido de ${target.customer}?`
                    }}
                </h2>
                <p v-if="target.approve" class="text-ink-soft">
                    Confira no extrato antes de confirmar. O valor entra no saldo na hora, e o cliente recebe um e-mail.
                </p>
                <TextField
                    v-else
                    v-model="form.reason"
                    label="Motivo (o cliente vai ver)"
                    required
                    maxlength="255"
                    autofocus
                    :error="form.errors.reason"
                />
                <div class="flex flex-wrap justify-end gap-3">
                    <SecondaryButton class="min-h-[54px]" @click="dialog?.close()">Voltar</SecondaryButton>
                    <PrimaryButton :disabled="form.processing">{{
                        target.approve ? 'Sim, adicionar créditos' : 'Recusar pedido'
                    }}</PrimaryButton>
                </div>
            </form>
        </dialog>
    </AppLayout>
</template>
