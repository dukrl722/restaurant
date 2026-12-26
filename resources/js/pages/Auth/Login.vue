<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3'

import PrimaryButton from '../../Components/PrimaryButton.vue'
import TextField from '../../Components/TextField.vue'
import AuthLayout from '../../Layouts/AuthLayout.vue'
import { t } from '../../lib/i18n'

const form = useForm({ email: '', password: '' })
const submit = () => form.post('/login', { onFinish: () => form.reset('password') })
</script>

<template>
    <AuthLayout :title="t('Sign in')">
        <p
            v-if="$page.props.status === 'password-reset'"
            role="status"
            class="rounded-xl bg-leaf-soft px-4 py-3 font-semibold text-leaf-strong"
        >
            {{ t('Password changed. Sign in with the new password.') }}
        </p>
        <form class="flex flex-col gap-6" @submit.prevent="submit">
            <TextField
                v-model="form.email"
                :label="t('Email')"
                type="email"
                autocomplete="username"
                :placeholder="t('name@example.com')"
                required
                :error="form.errors.email"
            />
            <TextField
                v-model="form.password"
                :label="t('Password')"
                type="password"
                autocomplete="current-password"
                required
                :error="form.errors.password"
            />
            <PrimaryButton class="w-full" :disabled="form.processing">{{ t('Sign in') }}</PrimaryButton>
        </form>
        <Link href="/recuperacao-de-senha" class="flex min-h-11 items-center self-center font-semibold text-link">{{
            t('I forgot my password')
        }}</Link>
        <p class="border-t border-line pt-5 text-center text-balance text-ink-soft">
            {{ t('No access yet? Contact the restaurant administration.') }}
        </p>
    </AuthLayout>
</template>
