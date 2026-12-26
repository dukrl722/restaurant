<script setup lang="ts">
import { t } from '../lib/i18n'
import { brl, signedBrl } from '../lib/money'
import type { BalanceEntry } from '../types'

defineProps<{ entries: BalanceEntry[] }>()
</script>

<template>
    <div class="relative overflow-x-auto rounded-xl border border-line bg-surface">
        <table class="w-full min-w-[720px] text-left tabular-nums">
            <thead class="border-b border-line text-sm text-ink-soft">
                <tr>
                    <th scope="col" class="px-5 py-3 font-semibold">{{ t('Date') }}</th>
                    <th scope="col" class="px-5 py-3 font-semibold">{{ t('Type') }}</th>
                    <th scope="col" class="px-5 py-3 font-semibold">{{ t('Description') }}</th>
                    <th scope="col" class="px-5 py-3 text-right font-semibold">{{ t('Amount') }}</th>
                    <th scope="col" class="px-5 py-3 text-right font-semibold">{{ t('Balance') }}</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="entry in entries" :key="entry.id" class="border-b border-line align-top last:border-0">
                    <td class="px-5 py-3.5 whitespace-nowrap">{{ entry.date }}</td>
                    <td class="px-5 py-3.5 font-semibold">{{ entry.type }}</td>
                    <td class="px-5 py-3.5">
                        <div>{{ entry.title }}</div>
                        <div v-if="entry.payment" class="text-[15px]">{{ entry.payment }}</div>
                        <div v-if="entry.detail" class="text-[15px] text-ink-soft">{{ entry.detail }}</div>
                    </td>
                    <td
                        class="px-5 py-3.5 text-right font-bold whitespace-nowrap"
                        :class="{ 'text-link': entry.amount > 0 }"
                    >
                        {{ signedBrl(entry.amount) }}
                    </td>
                    <td class="px-5 py-3.5 text-right whitespace-nowrap">{{ brl(entry.balance) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
