<script setup lang="ts">
import { Link, router, useForm } from '@inertiajs/vue3'

import PrimaryButton from '../../Components/PrimaryButton.vue'
import SecondaryButton from '../../Components/SecondaryButton.vue'
import TextField from '../../Components/TextField.vue'
import AppLayout from '../../Layouts/AppLayout.vue'
import type { Role } from '../../types'

const props = defineProps<{
    member: { id: number; name: string; email: string; active: boolean; role: Role; self: boolean } | null
}>()

const base = '/administracao/equipe'
const memberUrl = `${base}/${props.member?.id}`
const roles = [
    { value: 'attendant', name: 'Atendente', detail: 'Vê as reservas do dia e marca as refeições como servidas.' },
    { value: 'admin', name: 'Administração', detail: 'Acesso a tudo, inclusive saldos, preços e equipe.' },
]
const form = useForm({
    name: props.member?.name ?? '',
    email: props.member?.email ?? '',
    role: props.member?.role ?? 'attendant',
})
const save = () => (props.member ? form.put(memberUrl) : form.post(base))
</script>

<template>
    <AppLayout :title="member ? 'Editar pessoa' : 'Cadastrar pessoa'">
        <form
            class="flex max-w-[560px] flex-col gap-6 rounded-xl border border-line bg-white p-6"
            @submit.prevent="save"
        >
            <TextField
                v-model="form.name"
                label="Nome"
                required
                maxlength="255"
                autocomplete="off"
                :error="form.errors.name"
            />
            <TextField
                v-model="form.email"
                label="E-mail"
                type="email"
                required
                maxlength="255"
                autocomplete="off"
                :error="form.errors.email"
            />
            <fieldset class="flex flex-col gap-2" :disabled="member?.self">
                <legend class="mb-2 font-semibold">Perfil</legend>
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
                A pessoa recebe um e-mail para escolher a própria senha. O link vale por 7 dias.
            </p>
            <div class="flex flex-wrap items-center gap-4">
                <PrimaryButton :disabled="form.processing">{{
                    member ? 'Salvar' : 'Cadastrar e enviar convite'
                }}</PrimaryButton>
                <Link :href="base" class="flex min-h-11 items-center font-semibold text-leaf">Voltar</Link>
            </div>
        </form>

        <section v-if="member" class="flex max-w-[560px] flex-col gap-4 rounded-xl border border-line bg-white p-6">
            <h2 class="text-lg font-bold">Acesso</h2>
            <p v-if="member.self">
                Esta é a sua conta. Só outra pessoa da administração pode mudar o seu perfil ou desativar o seu acesso.
            </p>
            <template v-else>
                <p>
                    {{
                        member.active
                            ? 'Esta pessoa pode entrar no sistema.'
                            : 'Esta pessoa está desativada e não consegue entrar.'
                    }}
                </p>
                <div class="flex flex-wrap gap-3">
                    <SecondaryButton v-if="member.active" @click="router.post(`${memberUrl}/convite`)"
                        >Reenviar convite</SecondaryButton
                    >
                    <SecondaryButton
                        @click="router.post(`${memberUrl}/${member.active ? 'desativacao' : 'reativacao'}`)"
                        >{{ member.active ? 'Desativar acesso' : 'Reativar acesso' }}</SecondaryButton
                    >
                </div>
            </template>
        </section>
    </AppLayout>
</template>
