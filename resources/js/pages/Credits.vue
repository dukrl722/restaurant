<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3'
import { computed } from 'vue'

import PrimaryButton from '../Components/PrimaryButton.vue'
import SecondaryButton from '../Components/SecondaryButton.vue'
import TextField from '../Components/TextField.vue'
import AppLayout from '../Layouts/AppLayout.vue'
import { brl } from '../lib/money'
import type { CreditRequest } from '../types'

const props = defineProps<{ instructions: string | null; requests: CreditRequest[] }>()

const pending = computed(() => props.requests.find((item) => item.status === 'pending'))
const closed = computed(() => props.requests.filter((item) => item.status !== 'pending'))
const form = useForm({ amount: '' })
const send = () => form.post('/creditos', { preserveScroll: true, onSuccess: () => form.reset() })
const cancel = (request: CreditRequest) => {
    if (globalThis.confirm('Cancelar este pedido? Se você já pagou, não cancele: espere a confirmação.')) {
        router.post(`/creditos/${request.id}/cancelamento`, {}, { preserveScroll: true })
    }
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
        <div class="flex max-w-[620px] flex-col gap-7">
            <section v-if="pending" class="flex flex-col gap-4 rounded-xl border border-line bg-white p-6">
                <h2 class="text-lg font-bold">Seu pedido de {{ brl(pending.amount) }} está aguardando</h2>
                <div>
                    <h3 class="font-semibold">Como pagar</h3>
                    <p class="break-words whitespace-pre-line">
                        {{ instructions ?? 'Combine o pagamento com a administração do restaurante.' }}
                    </p>
                </div>
                <p class="text-ink-soft">
                    O saldo entra depois que o restaurante conferir o pagamento. Você recebe um e-mail quando isso
                    acontecer.
                </p>
                <SecondaryButton class="self-start" @click="cancel(pending)">Cancelar pedido</SecondaryButton>
            </section>
            <form v-else class="flex flex-col gap-5 rounded-xl border border-line bg-white p-6" @submit.prevent="send">
                <h2 class="text-lg font-bold">Adicionar créditos</h2>
                <TextField
                    v-model="form.amount"
                    label="Quanto você quer adicionar? (R$)"
                    inputmode="decimal"
                    required
                    autocomplete="off"
                    :error="form.errors.amount"
                />
                <p class="text-ink-soft">Na próxima tela, você vê como pagar.</p>
                <PrimaryButton class="self-start" :disabled="form.processing">Pedir créditos</PrimaryButton>
            </form>

            <section v-if="closed.length" class="rounded-xl border border-line bg-white px-6 pt-6 pb-2">
                <h2 class="text-lg font-bold">Pedidos anteriores</h2>
                <ul>
                    <li v-for="item in closed" :key="item.id" class="border-b border-line py-3 last:border-0">
                        <div class="flex justify-between gap-4 font-semibold">
                            <span>{{ brl(item.amount) }}</span
                            ><span
                                :class="{
                                    'text-danger': item.status === 'rejected',
                                    'text-leaf': item.status === 'approved',
                                }"
                                >{{ item.status === 'cancelled' ? 'Cancelado' : item.statusLabel }}</span
                            >
                        </div>
                        <div class="text-[15px] text-ink-soft">{{ item.date }}</div>
                        <p v-if="item.reason" class="break-words">Motivo: {{ item.reason }}</p>
                    </li>
                </ul>
            </section>
        </div>
    </AppLayout>
</template>
