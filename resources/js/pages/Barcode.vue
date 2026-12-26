<script setup lang="ts">
import { Link } from '@inertiajs/vue3'

import BarcodeImage from '../Components/BarcodeImage.vue'
import AppLayout from '../Layouts/AppLayout.vue'
import { t } from '../lib/i18n'

defineProps<{
    name: string
    category: string
    code: string
    reservations: { id: number; meal: string; time: string; items: string; served: string | null }[]
}>()
</script>

<template>
    <AppLayout :title="t('My code')">
        <section class="flex max-w-[480px] flex-col gap-4 rounded-xl border border-line bg-surface p-5">
            <div>
                <h2 class="text-xl font-bold">{{ name }}</h2>
                <p class="text-ink-soft">{{ category }}</p>
            </div>
            <BarcodeImage :code="code" :label="t('Barcode: :code', { code })" />
            <p class="text-center text-xl font-semibold tracking-widest break-all tabular-nums">{{ code }}</p>
            <p class="text-ink-soft">
                {{
                    t(
                        'Show this code at the entrance. If the reader does not pick it up, turn up the screen brightness.',
                    )
                }}
            </p>
        </section>
        <section class="flex max-w-[480px] flex-col gap-3">
            <h2 class="text-lg font-bold">{{ t('Your reservations for today') }}</h2>
            <p v-if="!reservations.length" class="rounded-xl border border-line bg-surface p-5">
                {{ t('You have no reservations for today.') }}
                <Link href="/reservations" class="font-semibold text-link">{{ t('Reserve a meal') }}</Link>
            </p>
            <ul v-else class="rounded-xl border border-line bg-surface">
                <li v-for="item in reservations" :key="item.id" class="border-b border-line px-5 py-3 last:border-0">
                    <div class="flex justify-between gap-4">
                        <strong>{{ t(':meal at :time', { meal: item.meal, time: item.time }) }}</strong>
                        <span v-if="item.served" class="font-semibold text-link">{{
                            t('Served :time', { time: item.served })
                        }}</span>
                    </div>
                    <div class="text-ink-soft">{{ item.items }}</div>
                </li>
            </ul>
        </section>
    </AppLayout>
</template>
