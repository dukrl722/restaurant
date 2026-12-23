<script setup>
import { useForm, usePage } from '@inertiajs/vue3';
import PrimaryButton from '../Components/PrimaryButton.vue';
import TextField from '../Components/TextField.vue';
import AppLayout from '../Layouts/AppLayout.vue';

defineProps({ name: { type: String, required: true }, email: { type: String, required: true } });

const isAdmin = usePage().props.auth.user.role === 'admin';
const form = useForm({ current_password: '', password: '', password_confirmation: '' });
const submit = () => form.put('/minha-conta/senha', { preserveScroll: true, preserveState: 'errors', onError: () => form.reset() });
</script>

<template>
    <AppLayout title="Minha conta">
        <div class="flex max-w-[560px] flex-col gap-7">
            <section class="flex flex-col gap-1 rounded-xl border border-line bg-white p-6">
                <h2 class="text-lg font-bold">{{ name }}</h2>
                <p class="break-words text-ink-soft">{{ email }}</p>
                <p v-if="!isAdmin" class="mt-2 text-[15px] text-ink-soft">Para corrigir nome ou e-mail, fale com a administração.</p>
            </section>
            <form class="flex flex-col gap-5 rounded-xl border border-line bg-white p-6" @submit.prevent="submit">
                <h2 class="text-lg font-bold">Trocar senha</h2>
                <input type="text" autocomplete="username" :value="email" readonly hidden />
                <TextField v-model="form.current_password" label="Senha atual" type="password" autocomplete="current-password" required :error="form.errors.current_password" />
                <TextField v-model="form.password" label="Nova senha (pelo menos 8 caracteres)" type="password" autocomplete="new-password" minlength="8" required :error="form.errors.password" />
                <TextField v-model="form.password_confirmation" label="Repita a nova senha" type="password" autocomplete="new-password" required />
                <PrimaryButton class="self-start" :disabled="form.processing">Salvar senha</PrimaryButton>
            </form>
        </div>
    </AppLayout>
</template>
