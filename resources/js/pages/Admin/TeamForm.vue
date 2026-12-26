<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3'

import PrimaryButton from '../../Components/PrimaryButton.vue'
import SecondaryButton from '../../Components/SecondaryButton.vue'
import TextField from '../../Components/TextField.vue'
import AppLayout from '../../Layouts/AppLayout.vue'
import { t } from '../../lib/i18n'
import type { Role } from '../../types'

const props = defineProps<{
    member: { id: number; name: string; email: string; active: boolean; role: Role; self: boolean } | null
}>()

const base = '/administracao/equipe'
const memberUrl = `${base}/${props.member?.id}`
const roles = [
    {
        value: 'attendant',
        name: t('Attendant'),
        detail: t('Sees the reservations of the day and marks meals as served.'),
    },
    {
        value: 'admin',
        name: t('Administration'),
        detail: t('Access to everything, including balances, prices and team.'),
    },
]
const form = useForm({
    name: props.member?.name ?? '',
    email: props.member?.email ?? '',
    role: props.member?.role ?? 'attendant',
})
const save = () => (props.member ? form.put(memberUrl) : form.post(base))
</script>

<template>
    <AppLayout :title="member ? t('Edit person') : t('Add person')">
        <form
            class="flex max-w-[560px] flex-col gap-6 rounded-xl border border-line bg-surface p-6"
            @submit.prevent="save"
        >
            <TextField
                v-model="form.name"
                :label="t('Name')"
                required
                maxlength="255"
                autocomplete="off"
                :error="form.errors.name"
            />
            <TextField
                v-model="form.email"
                :label="t('Email')"
                type="email"
                required
                maxlength="255"
                autocomplete="off"
                :error="form.errors.email"
            />
            <fieldset class="flex flex-col gap-2" :disabled="member?.self">
                <legend class="mb-2 font-semibold">{{ t('Role') }}</legend>
                <label
                    v-for="role in roles"
                    :key="role.value"
                    class="flex cursor-pointer items-start gap-3 rounded-xl border border-line p-4 has-checked:border-leaf has-checked:bg-leaf-soft has-disabled:cursor-default"
                >
                    <input
                        v-model="form.role"
                        type="radio"
                        name="role"
                        :value="role.value"
                        class="mt-1 size-4 accent-leaf"
                    />
                    <span
                        ><span class="block font-semibold">{{ role.name }}</span
                        ><span class="text-[15px] text-ink-soft">{{ role.detail }}</span></span
                    >
                </label>
                <p v-if="form.errors.role" role="alert" class="text-danger">{{ form.errors.role }}</p>
            </fieldset>
            <p v-if="!member" class="text-ink-soft">
                {{ t('The person gets an email to choose their own password. The link is valid for 7 days.') }}
            </p>
            <div class="flex flex-wrap items-center gap-4">
                <PrimaryButton :disabled="form.processing">{{
                    member ? t('Save') : t('Add and send invitation')
                }}</PrimaryButton>
                <Link :href="base" class="flex min-h-11 items-center font-semibold text-link">{{ t('Back') }}</Link>
            </div>
        </form>

        <section v-if="member" class="flex max-w-[560px] flex-col gap-4 rounded-xl border border-line bg-surface p-6">
            <h2 class="text-lg font-bold">{{ t('Access') }}</h2>
            <p v-if="member.self">
                {{
                    t(
                        'This is your account. Only another person from the administration can change your role or deactivate your access.',
                    )
                }}
            </p>
            <template v-else>
                <p>
                    {{
                        member.active
                            ? t('This person can sign in.')
                            : t('This person is deactivated and cannot sign in.')
                    }}
                </p>
                <div class="flex flex-wrap gap-3">
                    <SecondaryButton v-if="member.active" @click="router.post(`${memberUrl}/convite`)">{{
                        t('Resend invitation')
                    }}</SecondaryButton>
                    <SecondaryButton
                        @click="router.post(`${memberUrl}/${member.active ? 'desativacao' : 'reativacao'}`)"
                        >{{ member.active ? t('Deactivate access') : t('Reactivate access') }}</SecondaryButton
                    >
                </div>
            </template>
        </section>
    </AppLayout>
</template>
