<script setup>
import { useForm } from '@inertiajs/vue3';
import PrimaryButton from '../../Components/PrimaryButton.vue';
import SecondaryButton from '../../Components/SecondaryButton.vue';
import TextField from '../../Components/TextField.vue';
import AppLayout from '../../Layouts/AppLayout.vue';

const props = defineProps({ meals: { type: Array, required: true } });

const form = useForm({
    meals: Object.fromEntries(props.meals.map(({ key, price, deadline, late_fee, slots }) => [key, { price, deadline, late_fee, slots: slots.map((slot) => ({ time: slot.time, seats: String(slot.seats) })) }])),
});
const save = () => form.put('/administracao/precos', { preserveScroll: true, preserveState: 'errors' });

const currency = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
const toNumber = (text) => (/^\d+([.,]\d{1,2})?$/.test(text) ? Number(text.replace(',', '.')) : null);

function summary({ price, deadline, late_fee }) {
    const base = toNumber(price);
    const fee = toNumber(late_fee);
    if (!base || fee === null || !deadline) return 'Preencha o prazo e valores como 8,00. Use 0 para não cobrar acréscimo.';
    if (fee === 0) return `O cliente paga ${currency.format(base)} em qualquer horário.`;
    return `O cliente paga ${currency.format(base)} até as ${deadline} e ${currency.format(base + fee)} depois disso.`;
}
</script>

<template>
    <AppLayout title="Preços e horários">
        <form class="flex flex-col gap-7" @submit.prevent="save">
            <section v-for="meal in meals" :key="meal.key" :aria-label="meal.name" class="flex flex-col gap-4 rounded-xl border border-line bg-white p-6">
                <h2 class="text-[22px] font-bold">{{ meal.name }}</h2>
                <div class="flex flex-wrap gap-4">
                    <TextField v-model="form.meals[meal.key].price" label="Preço por refeição (R$)" inputmode="decimal" required class-name="flex-[1_1_200px]" :error="form.errors[`meals.${meal.key}.price`]" />
                    <TextField v-model="form.meals[meal.key].deadline" label="Reservar até" type="time" required class-name="flex-[1_1_200px]" :error="form.errors[`meals.${meal.key}.deadline`]" />
                    <TextField v-model="form.meals[meal.key].late_fee" label="Acréscimo fora do prazo (R$)" inputmode="decimal" required class-name="flex-[1_1_200px]" :error="form.errors[`meals.${meal.key}.late_fee`]" />
                </div>
                <p aria-live="polite" class="text-ink-soft">{{ summary(form.meals[meal.key]) }}</p>
                <fieldset class="flex flex-col gap-3 border-t border-line pt-4">
                    <legend class="float-left mb-3 text-lg font-bold">Horários e vagas</legend>
                    <div v-for="(slot, index) in form.meals[meal.key].slots" :key="index" class="flex flex-wrap items-start gap-4">
                        <TextField v-model="slot.time" label="Horário" type="time" required class-name="w-[150px]" :error="form.errors[`meals.${meal.key}.slots.${index}.time`]" />
                        <TextField v-model="slot.seats" label="Vagas" inputmode="numeric" required class-name="w-[110px]" :error="form.errors[`meals.${meal.key}.slots.${index}.seats`]" />
                        <SecondaryButton class="mt-8 min-h-[52px]" :aria-label="`Remover horário ${slot.time}`" @click="form.meals[meal.key].slots.splice(index, 1)">Remover</SecondaryButton>
                    </div>
                    <p v-if="form.errors[`meals.${meal.key}.slots`]" role="alert" class="text-danger">{{ form.errors[`meals.${meal.key}.slots`] }}</p>
                    <SecondaryButton class="self-start" @click="form.meals[meal.key].slots.push({ time: '', seats: '' })">Adicionar horário</SecondaryButton>
                </fieldset>
            </section>
            <div class="flex flex-wrap items-center gap-4">
                <PrimaryButton :disabled="form.processing || !form.isDirty">Salvar</PrimaryButton>
                <span v-if="form.isDirty" class="font-semibold">Alterações não salvas</span>
            </div>
            <p class="text-[15px] text-ink-soft">As mudanças valem para novas reservas. As já feitas mantêm o valor e o horário.</p>
        </form>
    </AppLayout>
</template>
