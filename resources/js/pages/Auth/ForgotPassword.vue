<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3'

import PrimaryButton from '../../Components/PrimaryButton.vue'
import TextField from '../../Components/TextField.vue'
import AuthLayout from '../../Layouts/AuthLayout.vue'

const form = useForm({ email: '' })
</script>

<template>
    <AuthLayout v-if="$page.props.status === 'link-sent'" title="Confira seu e-mail">
        <p role="status">Se houver uma conta com esse endereço, você vai receber um link para criar uma nova senha.</p>
        <Link href="/login" class="flex min-h-11 items-center font-semibold text-leaf">Voltar para entrar</Link>
    </AuthLayout>
    <AuthLayout v-else title="Recuperar senha">
        <p>Informe seu e-mail para receber um link e criar uma nova senha.</p>
        <form class="flex flex-col gap-6" @submit.prevent="form.post('/recuperacao-de-senha')">
            <TextField
                v-model="form.email"
                label="E-mail"
                type="email"
                autocomplete="username"
                placeholder="nome@exemplo.com"
                required
                :error="form.errors.email"
            />
            <PrimaryButton class="w-full" :disabled="form.processing">Enviar link</PrimaryButton>
        </form>
        <Link href="/login" class="flex min-h-11 items-center self-center font-semibold text-leaf"
            >Voltar para entrar</Link
        >
    </AuthLayout>
</template>
