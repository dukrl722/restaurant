<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3'

import Pagination from '../../Components/Pagination.vue'
import SecondaryButton from '../../Components/SecondaryButton.vue'
import TextField from '../../Components/TextField.vue'
import AppLayout from '../../Layouts/AppLayout.vue'
import { brl } from '../../lib/money'
import type { Paginated } from '../../types'

const props = defineProps<{
    customers: Paginated<{ id: number; name: string; email: string; active: boolean; balance_cents: number }>
    search: string
}>()

const base = '/administracao/clientes'
const form = useForm({ busca: props.search })
</script>

<template>
    <AppLayout title="Clientes">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <form role="search" class="flex flex-[0_1_460px] items-end gap-2" @submit.prevent="form.get(base)">
                <TextField v-model="form.busca" label="Buscar por nome ou e-mail" type="search" class-name="flex-1" />
                <SecondaryButton type="submit" class="min-h-[52px]">Buscar</SecondaryButton>
            </form>
            <Link
                :href="`${base}/novo`"
                class="flex min-h-[54px] items-center rounded-xl bg-leaf px-6 text-[17px] font-bold text-white hover:bg-leaf-dark"
                >Cadastrar cliente</Link
            >
        </div>

        <p v-if="!customers.data.length" class="rounded-xl border border-line bg-white p-6">
            {{ search ? 'Nenhum cliente encontrado para essa busca.' : 'Nenhum cliente cadastrado.' }}
        </p>
        <div v-else class="relative overflow-x-auto rounded-xl border border-line bg-white">
            <table class="w-full min-w-[620px] text-left">
                <thead class="border-b border-line text-sm text-ink-soft">
                    <tr>
                        <th scope="col" class="px-5 py-3 font-semibold">Nome</th>
                        <th scope="col" class="px-5 py-3 font-semibold">E-mail</th>
                        <th scope="col" class="px-5 py-3 font-semibold">Acesso</th>
                        <th scope="col" class="px-5 py-3 text-right font-semibold">Saldo</th>
                        <th scope="col" class="px-5 py-3"><span class="sr-only">Ações</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="customer in customers.data"
                        :key="customer.id"
                        class="border-b border-line last:border-0"
                    >
                        <th scope="row" class="px-5 py-2 font-semibold">{{ customer.name }}</th>
                        <td class="px-5 py-2">{{ customer.email }}</td>
                        <td class="px-5 py-2" :class="{ 'font-semibold text-danger': !customer.active }">
                            {{ customer.active ? 'Ativo' : 'Desativado' }}
                        </td>
                        <td class="px-5 py-2 text-right tabular-nums">{{ brl(customer.balance_cents) }}</td>
                        <td class="px-5 py-2 text-right">
                            <Link
                                :href="`${base}/${customer.id}/edicao`"
                                :aria-label="`Editar ${customer.name}`"
                                class="inline-flex min-h-11 items-center font-semibold text-leaf"
                                >Editar</Link
                            >
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination :page="customers" />
    </AppLayout>
</template>
