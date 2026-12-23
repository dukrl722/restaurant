<script setup>
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import PrimaryButton from '../../Components/PrimaryButton.vue';
import SecondaryButton from '../../Components/SecondaryButton.vue';
import TextField from '../../Components/TextField.vue';
import AppLayout from '../../Layouts/AppLayout.vue';
import { brl } from '../../lib/money';

const props = defineProps({
    date: { type: String, required: true },
    dateLabel: { type: String, required: true },
    canCancel: { type: Boolean, required: true },
    meals: { type: Array, required: true },
});

const open = (date) => date && router.get('/administracao/reservas', { data: date });

const dialog = ref(null);
const target = ref(null);
const form = useForm({ reason: '' });
const ask = (next) => {
    form.reset();
    form.clearErrors();
    target.value = next;
    dialog.value.showModal();
};
const askOne = (meal, item) => ask({ url: `/administracao/reservas/${item.id}/cancelar`, data: {}, title: `Cancelar a reserva de ${item.customer}?`, detail: `${meal.name} às ${item.time}: ${item.items}`, refund: item.refund });
const askMeal = (meal) =>
    ask({
        url: '/administracao/reservas/cancelar',
        data: { date: props.date, meal: meal.key },
        title: `Cancelar todas as reservas: ${meal.name.toLowerCase()}?`,
        detail: `${meal.reservations.length} ${meal.reservations.length === 1 ? 'reserva' : 'reservas'} de ${props.dateLabel}. Depois, feche o dia ou remova os pratos em Cardápio para impedir novas reservas.`,
        refund: meal.refund,
    });
const confirm = () => form.transform((data) => ({ ...data, ...target.value.data })).post(target.value.url, { preserveScroll: true, preserveState: 'errors' });
</script>

<template>
    <AppLayout title="Reservas do dia">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 class="text-lg font-bold first-letter:uppercase">{{ dateLabel }}</h2>
            <TextField :model-value="date" label="Dia" type="date" @change="open($event.target.value)" />
        </div>
        <section v-for="meal in meals" :key="meal.key" class="flex flex-col gap-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-[22px] font-bold">{{ meal.name }} <span class="text-base font-normal text-ink-soft">{{ meal.total }} {{ meal.total === 1 ? 'refeição' : 'refeições' }}</span></h2>
                <SecondaryButton v-if="canCancel && meal.total" @click="askMeal(meal)">Cancelar todas</SecondaryButton>
            </div>
            <p v-if="!meal.total" class="rounded-xl border border-line bg-white p-6">Nenhuma reserva.</p>
            <template v-else>
                <ul class="flex flex-wrap gap-2">
                    <li v-for="dish in meal.dishes" :key="dish.name" class="rounded-xl bg-leaf-soft px-4 py-2.5"><strong>{{ dish.quantity }}×</strong> {{ dish.name }}</li>
                </ul>
                <div class="relative overflow-x-auto rounded-xl border border-line bg-white">
                    <table class="w-full min-w-[680px] text-left">
                        <thead class="border-b border-line text-sm text-ink-soft">
                            <tr>
                                <th scope="col" class="px-5 py-3 font-semibold">Horário</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Cliente</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Pratos</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Alergias ou observações</th>
                                <th v-if="canCancel" scope="col" class="px-5 py-3"><span class="sr-only">Ações</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="item in meal.reservations" :key="item.id" class="border-b border-line align-top last:border-0">
                                <td class="px-5 py-3 font-semibold">{{ item.time }}</td>
                                <td class="px-5 py-3">{{ item.customer }}</td>
                                <td class="px-5 py-3">{{ item.items }}</td>
                                <td class="px-5 py-3 font-semibold">{{ item.notes }}</td>
                                <td v-if="canCancel" class="px-5 py-1.5 text-right"><SecondaryButton :aria-label="`Cancelar reserva de ${item.customer}`" @click="askOne(meal, item)">Cancelar</SecondaryButton></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </template>
        </section>

        <dialog ref="dialog" aria-labelledby="cancel-title" class="m-auto w-[min(480px,calc(100%-32px))] rounded-2xl p-6 text-ink backdrop:bg-black/50">
            <form v-if="target" class="flex flex-col gap-4" @submit.prevent="confirm">
                <h2 id="cancel-title" class="text-[22px] leading-tight font-bold">{{ target.title }}</h2>
                <p class="text-ink-soft">{{ target.detail }}</p>
                <TextField v-model="form.reason" label="Motivo (o cliente vai ver)" required maxlength="255" autofocus :error="form.errors.reason" />
                <p><strong>{{ brl(target.refund) }}</strong> {{ target.data.meal ? 'voltam para o saldo dos clientes' : 'voltam para o saldo do cliente' }}, com aviso por e-mail.</p>
                <div class="flex flex-wrap justify-end gap-3">
                    <SecondaryButton class="min-h-[54px]" @click="dialog.close()">Voltar</SecondaryButton>
                    <PrimaryButton :disabled="form.processing">Confirmar cancelamento</PrimaryButton>
                </div>
            </form>
        </dialog>
    </AppLayout>
</template>
