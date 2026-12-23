<script setup>
import { Link, router, useForm } from '@inertiajs/vue3';
import BalanceTable from '../../Components/BalanceTable.vue';
import PrimaryButton from '../../Components/PrimaryButton.vue';
import SecondaryButton from '../../Components/SecondaryButton.vue';
import TextField from '../../Components/TextField.vue';
import AppLayout from '../../Layouts/AppLayout.vue';
import { brl } from '../../lib/money';

const props = defineProps({ customer: { type: Object, default: null }, entries: { type: Array, default: () => [] } });

const base = '/administracao/clientes';
const form = useForm({ name: props.customer?.name ?? '', email: props.customer?.email ?? '' });
const save = () => (props.customer ? form.put(`${base}/${props.customer.id}`) : form.post(base));

const balance = useForm({ operation: 'add', amount: '', reason: '' });
const saveBalance = () => balance.post(`${base}/${props.customer.id}/saldo`, { preserveScroll: true, onSuccess: () => balance.reset() });
</script>

<template>
    <AppLayout :title="customer ? 'Editar cliente' : 'Cadastrar cliente'">
        <form class="flex max-w-[560px] flex-col gap-6 rounded-xl border border-line bg-white p-6" @submit.prevent="save">
            <TextField v-model="form.name" label="Nome" required maxlength="255" autocomplete="off" :error="form.errors.name" />
            <TextField v-model="form.email" label="E-mail" type="email" required maxlength="255" autocomplete="off" :error="form.errors.email" />
            <p v-if="!customer" class="text-ink-soft">O cliente recebe um e-mail para escolher a própria senha. O link vale por 7 dias.</p>
            <div class="flex flex-wrap items-center gap-4">
                <PrimaryButton :disabled="form.processing">{{ customer ? 'Salvar' : 'Cadastrar e enviar convite' }}</PrimaryButton>
                <Link :href="base" class="flex min-h-11 items-center font-semibold text-leaf">Voltar</Link>
            </div>
        </form>

        <section v-if="customer" class="flex flex-col gap-4 rounded-xl border border-line bg-white p-6">
            <h2 class="text-lg font-bold">Saldo: {{ brl(customer.balance) }}</h2>
            <form class="flex flex-wrap items-start gap-4" @submit.prevent="saveBalance">
                <div class="flex flex-[0_1_180px] flex-col gap-2">
                    <label for="operation" class="font-semibold">Operação</label>
                    <select id="operation" v-model="balance.operation" class="min-h-[52px] rounded-xl border border-line-strong bg-white px-3 text-[17px]">
                        <option value="add">Adicionar</option>
                        <option value="remove">Retirar</option>
                    </select>
                </div>
                <TextField v-model="balance.amount" label="Valor (R$)" inputmode="decimal" required class-name="flex-[0_1_160px]" :error="balance.errors.amount ?? balance.errors.balance" />
                <TextField
                    v-model="balance.reason"
                    :label="balance.operation === 'add' ? 'Observação (opcional)' : 'Motivo'"
                    :required="balance.operation === 'remove'"
                    maxlength="255"
                    class-name="flex-[1_1_240px]"
                    :error="balance.errors.reason"
                />
                <PrimaryButton class="mt-8" :disabled="balance.processing">{{ balance.operation === 'add' ? 'Adicionar créditos' : 'Retirar créditos' }}</PrimaryButton>
            </form>
            <template v-if="entries.length">
                <h3 class="font-semibold">Últimos movimentos</h3>
                <BalanceTable :entries="entries" />
            </template>
        </section>

        <section v-if="customer" class="flex max-w-[560px] flex-col gap-4 rounded-xl border border-line bg-white p-6">
            <h2 class="text-lg font-bold">Acesso</h2>
            <p>{{ customer.active ? 'Este cliente pode entrar no sistema.' : 'Este cliente está desativado e não consegue entrar.' }}</p>
            <div class="flex flex-wrap gap-3">
                <SecondaryButton v-if="customer.active" @click="router.post(`${base}/${customer.id}/convite`)">Reenviar convite</SecondaryButton>
                <SecondaryButton @click="router.put(`${base}/${customer.id}/acesso`, { active: !customer.active })">
                    {{ customer.active ? 'Desativar acesso' : 'Reativar acesso' }}
                </SecondaryButton>
            </div>
        </section>
    </AppLayout>
</template>
