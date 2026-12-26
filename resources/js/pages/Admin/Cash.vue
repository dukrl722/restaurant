<script setup lang="ts">
import { router } from '@inertiajs/vue3'

import TextField from '../../Components/TextField.vue'
import AppLayout from '../../Layouts/AppLayout.vue'
import { t, tc } from '../../lib/i18n'
import { brl, signedBrl } from '../../lib/money'

interface CashRow {
    key: string
    name: string
    count: number
    added: number
    withdrawn: number
    net: number
}

defineProps<{
    date: string
    dateLabel: string
    methods: CashRow[]
    total: CashRow
    outside: CashRow[]
    entries: {
        id: number
        time: string
        customer: string
        payment: string
        detail: string | null
        author: string | null
        amount: number
    }[]
}>()

const open = (event: Event) => {
    const date = (event.target as HTMLInputElement).value
    if (date) {
        router.get('/admin/cash', { date })
    }
}
</script>

<template>
    <AppLayout :title="t('Cash of the day')">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 class="text-lg font-bold first-letter:uppercase">{{ dateLabel }}</h2>
            <TextField :model-value="date" :label="t('Day')" type="date" @change="open" />
        </div>

        <dl class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div
                v-for="row in [...methods, total]"
                :key="row.key"
                class="flex flex-col gap-1 rounded-xl border p-5"
                :class="row.key === 'total' ? 'border-leaf bg-leaf-tint' : 'border-line bg-surface'"
            >
                <dt class="text-ink-soft">{{ row.name }}</dt>
                <dd class="text-[28px] leading-tight font-semibold tabular-nums">{{ brl(row.net) }}</dd>
                <dd class="text-[15px] text-ink-soft">
                    {{ tc(':count entry|:count entries', row.count)
                    }}<template v-if="row.withdrawn">
                        ({{
                            t(':added added, :withdrawn withdrawn', {
                                added: brl(row.added),
                                withdrawn: brl(-row.withdrawn),
                            })
                        }})</template
                    >
                </dd>
            </div>
        </dl>
        <p v-for="row in outside" :key="row.key" class="rounded-xl border border-line bg-surface px-5 py-4">
            <strong>{{ row.name }}: {{ brl(row.net) }}</strong>
            {{ ' ' }}
            <span class="text-ink-soft">{{ t('Not included in the total received.') }}</span>
        </p>

        <section class="flex flex-col gap-3">
            <h2 class="text-lg font-bold">{{ t('Entries of the day') }}</h2>
            <p v-if="!entries.length" class="rounded-xl border border-line bg-surface p-6">
                {{ t('No credits were added or withdrawn on this day.') }}
            </p>
            <div v-else class="relative overflow-x-auto rounded-xl border border-line bg-surface">
                <table class="w-full min-w-[760px] text-left tabular-nums">
                    <thead class="border-b border-line text-sm text-ink-soft">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ t('Time') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ t('Customer') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ t('Payment method') }}</th>
                            <th scope="col" class="px-5 py-3 font-semibold">{{ t('Entered by') }}</th>
                            <th scope="col" class="px-5 py-3 text-right font-semibold">{{ t('Amount') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="entry in entries"
                            :key="entry.id"
                            class="border-b border-line align-top last:border-0"
                        >
                            <td class="px-5 py-3">{{ entry.time }}</td>
                            <td class="px-5 py-3">
                                <div class="font-semibold">{{ entry.customer }}</div>
                                <div v-if="entry.detail" class="text-[15px] text-ink-soft">{{ entry.detail }}</div>
                            </td>
                            <td class="px-5 py-3">{{ entry.payment }}</td>
                            <td class="px-5 py-3">{{ entry.author }}</td>
                            <td
                                class="px-5 py-3 text-right font-bold whitespace-nowrap"
                                :class="{ 'text-link': entry.amount > 0 }"
                            >
                                {{ signedBrl(entry.amount) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </AppLayout>
</template>
