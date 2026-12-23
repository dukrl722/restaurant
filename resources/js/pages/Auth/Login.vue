<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3'

import PrimaryButton from '../../Components/PrimaryButton.vue'
import TextField from '../../Components/TextField.vue'
import AuthLayout from '../../Layouts/AuthLayout.vue'

const form = useForm({ email: '', password: '' })
const submit = () => form.post('/login', { onFinish: () => form.reset('password') })
</script>

<template>
    <AuthLayout title="Entrar">
        <p
            v-if="$page.props.status === 'password-reset'"
            role="status"
            class="rounded-xl bg-leaf-soft px-4 py-3 font-semibold text-leaf-dark"
        >
            Senha alterada. Entre com a nova senha.
        </p>
        <form class="flex flex-col gap-6" @submit.prevent="submit">
            <TextField
                v-model="form.email"
                label="E-mail"
                type="email"
                autocomplete="username"
                placeholder="nome@exemplo.com"
                required
                :error="form.errors.email"
            />
            <TextField
                v-model="form.password"
                label="Senha"
                type="password"
                autocomplete="current-password"
                required
                :error="form.errors.password"
            />
            <PrimaryButton class="w-full" :disabled="form.processing">Entrar</PrimaryButton>
        </form>
        <Link href="/recuperacao-de-senha" class="flex min-h-11 items-center self-center font-semibold text-leaf"
            >Esqueci minha senha</Link
        >
        <p class="border-t border-line pt-5 text-center text-balance text-ink-soft">
            Ainda não tem acesso? Fale com a administração do restaurante.
        </p>
    </AuthLayout>
</template>
