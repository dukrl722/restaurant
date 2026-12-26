<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3'

import PrimaryButton from '../../Components/PrimaryButton.vue'
import TextField from '../../Components/TextField.vue'
import AuthLayout from '../../Layouts/AuthLayout.vue'
import { t } from '../../lib/i18n'

const form = useForm({ email: '' })
</script>

<template>
    <AuthLayout v-if="$page.props.status === 'link-sent'" :title="t('Check your email')">
        <p role="status">
            {{ t('If there is an account with this address, you will receive a link to create a new password.') }}
        </p>
        <Link href="/login" class="flex min-h-11 items-center font-semibold text-leaf">{{ t('Back to sign in') }}</Link>
    </AuthLayout>
    <AuthLayout v-else :title="t('Recover password')">
        <p>{{ t('Enter your email to receive a link and create a new password.') }}</p>
        <form class="flex flex-col gap-6" @submit.prevent="form.post('/recuperacao-de-senha')">
            <TextField
                v-model="form.email"
                :label="t('Email')"
                type="email"
                autocomplete="username"
                :placeholder="t('name@example.com')"
                required
                :error="form.errors.email"
            />
            <PrimaryButton class="w-full" :disabled="form.processing">{{ t('Send link') }}</PrimaryButton>
        </form>
        <Link href="/login" class="flex min-h-11 items-center self-center font-semibold text-leaf">{{
            t('Back to sign in')
        }}</Link>
    </AuthLayout>
</template>
