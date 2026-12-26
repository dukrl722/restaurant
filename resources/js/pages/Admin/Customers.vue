<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3'

import Pagination from '../../Components/Pagination.vue'
import SecondaryButton from '../../Components/SecondaryButton.vue'
import TextField from '../../Components/TextField.vue'
import AppLayout from '../../Layouts/AppLayout.vue'
import { t } from '../../lib/i18n'
import { brl } from '../../lib/money'
import type { Paginated } from '../../types'

const props = defineProps<{
    customers: Paginated<{
        id: number
        name: string
        email: string
        active: boolean
        category: string
        registration: string | null
        balance_cents: number
    }>
    search: string
}>()

const base = '/admin/customers'
const form = useForm({ search: props.search })
</script>

<template>
    <AppLayout :title="t('Customers')">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <form role="search" class="flex flex-[0_1_460px] items-end gap-2" @submit.prevent="form.get(base)">
                <TextField
                    v-model="form.search"
                    :label="t('Search by name, email or registration number')"
                    type="search"
                    class-name="flex-1"
                />
                <SecondaryButton type="submit" class="min-h-[52px]">{{ t('Search') }}</SecondaryButton>
            </form>
            <div class="flex flex-wrap items-center gap-3">
                <Link
                    :href="`${base}/imports/create`"
                    class="flex min-h-[54px] items-center rounded-xl border border-line-strong bg-surface px-6 text-[17px] font-semibold hover:bg-ground"
                    >{{ t('Import spreadsheet') }}</Link
                >
                <Link
                    :href="`${base}/create`"
                    class="flex min-h-[54px] items-center rounded-xl bg-leaf px-6 text-[17px] font-bold text-white hover:bg-leaf-dark"
                    >{{ t('Add customer') }}</Link
                >
            </div>
        </div>

        <p v-if="!customers.data.length" class="rounded-xl border border-line bg-surface p-6">
            {{ search ? t('No customers found for this search.') : t('No customers added.') }}
        </p>
        <div v-else class="relative overflow-x-auto rounded-xl border border-line bg-surface">
            <table class="w-full min-w-[980px] text-left">
                <thead class="border-b border-line text-sm text-ink-soft">
                    <tr>
                        <th scope="col" class="px-5 py-3 font-semibold">{{ t('Name') }}</th>
                        <th scope="col" class="px-5 py-3 font-semibold">{{ t('Registration number') }}</th>
                        <th scope="col" class="px-5 py-3 font-semibold">{{ t('Email') }}</th>
                        <th scope="col" class="px-5 py-3 font-semibold">{{ t('Category') }}</th>
                        <th scope="col" class="px-5 py-3 font-semibold">{{ t('Access') }}</th>
                        <th scope="col" class="px-5 py-3 text-right font-semibold">{{ t('Balance') }}</th>
                        <th scope="col" class="px-5 py-3"><span class="sr-only">{{ t('Actions') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="customer in customers.data"
                        :key="customer.id"
                        class="border-b border-line last:border-0"
                    >
                        <th scope="row" class="px-5 py-2 font-semibold">{{ customer.name }}</th>
                        <td class="px-5 py-2 tabular-nums">{{ customer.registration }}</td>
                        <td class="px-5 py-2">{{ customer.email }}</td>
                        <td class="px-5 py-2">{{ customer.category }}</td>
                        <td class="px-5 py-2" :class="{ 'font-semibold text-danger': !customer.active }">
                            {{ customer.active ? t('Active') : t('Deactivated') }}
                        </td>
                        <td class="px-5 py-2 text-right tabular-nums">{{ brl(customer.balance_cents) }}</td>
                        <td class="px-5 py-2 text-right whitespace-nowrap">
                            <Link
                                :href="`${base}/${customer.id}/edit#balance`"
                                :aria-label="t('Add credits for :name', { name: customer.name })"
                                class="mr-5 inline-flex min-h-11 items-center font-semibold text-link"
                                >{{ t('Add credits') }}</Link
                            >
                            <Link
                                :href="`${base}/${customer.id}/edit`"
                                :aria-label="t('Edit :name', { name: customer.name })"
                                class="inline-flex min-h-11 items-center font-semibold text-link"
                                >{{ t('Edit') }}</Link
                            >
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Pagination :page="customers" />
    </AppLayout>
</template>
