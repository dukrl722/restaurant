<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3'

import PrimaryButton from '../../Components/PrimaryButton.vue'
import TextField from '../../Components/TextField.vue'
import AuthLayout from '../../Layouts/AuthLayout.vue'

const props = defineProps<{ action: string; token: string; email: string }>()

const form = useForm({ token: props.token, email: props.email, password: '', password_confirmation: '' })
const submit = () => form.post(props.action, { onFinish: () => form.reset('password', 'password_confirmation') })
</script>

<template>
    <AuthLayout title="Criar senha">
        <form class="flex flex-col gap-6" @submit.prevent="submit">
            <TextField
                v-model="form.email"
                label="E-mail"
                type="email"
                autocomplete="username"
                required
                :error="form.errors.email"
            />
            <TextField
                v-model="form.password"
                label="Senha"
                type="password"
                autocomplete="new-password"
                minlength="8"
                required
                :error="form.errors.password"
            />
            <TextField
                v-model="form.password_confirmation"
                label="Repita a senha"
                type="password"
                autocomplete="new-password"
                required
            />
            <PrimaryButton class="w-full" :disabled="form.processing">Salvar senha</PrimaryButton>
        </form>
        <Link
            v-if="action === '/nova-senha'"
            href="/recuperacao-de-senha"
            class="flex min-h-11 items-center self-center font-semibold text-leaf"
            >Pedir outro link</Link
        >
    </AuthLayout>
</template>
