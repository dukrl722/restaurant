<script setup lang="ts">
import { Link } from '@inertiajs/vue3'

import AppLayout from '../../Layouts/AppLayout.vue'
import { t } from '../../lib/i18n'

defineProps<{ members: { id: number; name: string; email: string; active: boolean; role: string; self: boolean }[] }>()

const base = '/administracao/equipe'
</script>

<template>
    <AppLayout :title="t('Team')">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <p class="max-w-[560px] text-ink-soft">
                {{
                    t(
                        'Attendants only see the reservations of the day and mark meals as served. The administration has access to everything.',
                    )
                }}
            </p>
            <Link
                :href="`${base}/novo`"
                class="flex min-h-[54px] items-center rounded-xl bg-leaf px-6 text-[17px] font-bold text-white hover:bg-leaf-dark"
                >{{ t('Add person') }}</Link
            >
        </div>
        <div class="relative overflow-x-auto rounded-xl border border-line bg-surface">
            <table class="w-full min-w-[620px] text-left">
                <thead class="border-b border-line text-sm text-ink-soft">
                    <tr>
                        <th scope="col" class="px-5 py-3 font-semibold">{{ t('Name') }}</th>
                        <th scope="col" class="px-5 py-3 font-semibold">{{ t('Email') }}</th>
                        <th scope="col" class="px-5 py-3 font-semibold">{{ t('Role') }}</th>
                        <th scope="col" class="px-5 py-3 font-semibold">{{ t('Access') }}</th>
                        <th scope="col" class="px-5 py-3"><span class="sr-only">{{ t('Actions') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="member in members" :key="member.id" class="border-b border-line last:border-0">
                        <th scope="row" class="px-5 py-2 font-semibold">
                            {{ member.name
                            }}<span v-if="member.self" class="font-normal text-ink-soft"> {{ t('(you)') }}</span>
                        </th>
                        <td class="px-5 py-2">{{ member.email }}</td>
                        <td class="px-5 py-2">{{ member.role }}</td>
                        <td class="px-5 py-2" :class="{ 'font-semibold text-danger': !member.active }">
                            {{ member.active ? t('Active') : t('Deactivated') }}
                        </td>
                        <td class="px-5 py-2 text-right">
                            <Link
                                :href="`${base}/${member.id}/edicao`"
                                :aria-label="t('Edit :name', { name: member.name })"
                                class="inline-flex min-h-11 items-center font-semibold text-link"
                                >{{ t('Edit') }}</Link
                            >
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </AppLayout>
</template>
