<script setup>
import { Link, router, useForm, usePoll } from '@inertiajs/vue3';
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
    canServe: { type: Boolean, required: true },
    meals: { type: Array, required: true },
});

const open = (date) => date && router.get('/administracao/reservas', { data: date });

// Mantém a lista em dia quando há mais de um atendente.
usePoll(30000, { only: ['meals'] });

const onlyPending = ref(false);
const visible = (meal) => (onlyPending.value && props.canServe ? meal.reservations.filter((item) => !item.served) : meal.reservations);
const pending = (meal) => meal.reservations.filter((item) => !item.served);

const busy = ref(null);
const serve = (item, served) =>
    router.put(`/administracao/reservas/${item.id}/servida`, { served }, { preserveScroll: true, preserveState: true, onStart: () => (busy.value = item.id), onFinish: () => (busy.value = null) });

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
        title: `Cancelar ${meal.served ? 'as reservas restantes' : 'todas as reservas'}: ${meal.name.toLowerCase()}?`,
        detail: `${pending(meal).length} ${pending(meal).length === 1 ? 'reserva' : 'reservas'} de ${props.dateLabel}${meal.served ? ', sem contar as já servidas' : ''}. Depois, feche o dia ou remova os pratos em Cardápio para impedir novas reservas.`,
        refund: meal.refund,
    });
const confirm = () => form.transform((data) => ({ ...data, ...target.value.data })).post(target.value.url, { preserveScroll: true, preserveState: 'errors' });
</script>

<template>
    <AppLayout title="Reservas do dia">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 class="text-lg font-bold first-letter:uppercase">{{ dateLabel }}</h2>
            <div class="flex flex-wrap items-end gap-x-6 gap-y-3">
                <label v-if="canServe" class="flex min-h-[52px] cursor-pointer items-center gap-2.5 font-semibold"><input v-model="onlyPending" type="checkbox" class="size-5 accent-leaf" />Só as que faltam servir</label>
                <TextField :model-value="date" label="Dia" type="date" @change="open($event.target.value)" />
            </div>
        </div>
        <p v-if="$page.props.errors.reservation" role="alert" class="rounded-xl border border-danger bg-white px-4 py-3 font-semibold text-danger">{{ $page.props.errors.reservation }}</p>
        <section v-for="meal in meals" :key="meal.key" class="flex flex-col gap-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-[22px] font-bold">{{ meal.name }} <span class="text-base font-normal text-ink-soft">{{ meal.total }} {{ meal.total === 1 ? 'refeição' : 'refeições' }}<template v-if="canServe && meal.total">, {{ meal.served }} {{ meal.served === 1 ? 'servida' : 'servidas' }}</template></span></h2>
                <div class="flex flex-wrap gap-3">
                    <Link v-if="meal.total" :href="`/administracao/reservas/${date}/${meal.key}/cozinha`" :aria-label="`Lista da cozinha: ${meal.name.toLowerCase()}`" class="flex min-h-11 items-center rounded-[10px] border border-line-strong bg-white px-4 font-semibold hover:bg-ground">Lista da cozinha</Link>
                    <SecondaryButton v-if="canCancel && pending(meal).length" @click="askMeal(meal)">{{ meal.served ? 'Cancelar as restantes' : 'Cancelar todas' }}</SecondaryButton>
                </div>
            </div>
            <p v-if="!meal.total" class="rounded-xl border border-line bg-white p-6">Nenhuma reserva.</p>
            <template v-else>
                <ul class="flex flex-wrap gap-2">
                    <li v-for="dish in meal.dishes" :key="dish.name" class="rounded-xl bg-leaf-soft px-4 py-2.5"><strong>{{ dish.quantity }}×</strong> {{ dish.name }}</li>
                </ul>
                <p v-if="!visible(meal).length" class="rounded-xl border border-line bg-white p-6">Todas as reservas foram servidas.</p>
                <div v-else class="relative overflow-x-auto rounded-xl border border-line bg-white">
                    <table class="w-full min-w-[760px] text-left">
                        <thead class="border-b border-line text-sm text-ink-soft">
                            <tr>
                                <th scope="col" class="px-5 py-3 font-semibold">Cliente</th>
                                <th v-if="canServe" scope="col" class="px-5 py-3 font-semibold">Entrega</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Pratos</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Alergias ou observações</th>
                                <th v-if="canCancel" scope="col" class="px-5 py-3"><span class="sr-only">Ações</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="item in visible(meal)" :key="item.id" class="border-b border-line last:border-0">
                                <td class="px-5 py-3 max-sm:max-w-[150px]">
                                    <div class="font-semibold">{{ item.customer }}</div>
                                    <div class="text-ink-soft">{{ item.time }}</div>
                                </td>
                                <td v-if="canServe" class="px-5 py-1.5 whitespace-nowrap">
                                    <template v-if="item.served">
                                        <span class="font-semibold text-leaf">Servida {{ item.served }}</span>
                                        <button type="button" :disabled="busy === item.id" :aria-label="`Desfazer entrega de ${item.customer}`" class="min-h-11 sm:ml-2 max-sm:block text-[15px] text-ink-soft underline" @click="serve(item, false)">Desfazer</button>
                                    </template>
                                    <button v-else type="button" :disabled="busy === item.id" :aria-label="`Marcar reserva de ${item.customer} como servida`" class="min-h-11 rounded-[10px] bg-leaf px-5 font-bold text-white disabled:opacity-60" @click="serve(item, true)">Servir</button>
                                </td>
                                <td class="px-5 py-3">{{ item.items }}</td>
                                <td class="px-5 py-3 font-semibold">{{ item.notes }}</td>
                                <td v-if="canCancel" class="px-5 py-1.5 text-right"><SecondaryButton v-if="!item.served" :aria-label="`Cancelar reserva de ${item.customer}`" @click="askOne(meal, item)">Cancelar</SecondaryButton></td>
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
