<script setup>
import { router } from '@inertiajs/vue3';
import TextField from '../../Components/TextField.vue';
import AppLayout from '../../Layouts/AppLayout.vue';

defineProps({ date: { type: String, required: true }, dateLabel: { type: String, required: true }, meals: { type: Array, required: true } });

const open = (date) => date && router.get('/administracao/reservas', { data: date });
</script>

<template>
    <AppLayout title="Reservas do dia">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 class="text-lg font-bold first-letter:uppercase">{{ dateLabel }}</h2>
            <TextField :model-value="date" label="Dia" type="date" @change="open($event.target.value)" />
        </div>
        <section v-for="meal in meals" :key="meal.key" class="flex flex-col gap-3">
            <h2 class="text-[22px] font-bold">{{ meal.name }} <span class="text-base font-normal text-ink-soft">{{ meal.total }} {{ meal.total === 1 ? 'refeição' : 'refeições' }}</span></h2>
            <p v-if="!meal.total" class="rounded-xl border border-line bg-white p-6">Nenhuma reserva.</p>
            <template v-else>
                <ul class="flex flex-wrap gap-2">
                    <li v-for="dish in meal.dishes" :key="dish.name" class="rounded-xl bg-leaf-soft px-4 py-2.5"><strong>{{ dish.quantity }}×</strong> {{ dish.name }}</li>
                </ul>
                <div class="overflow-x-auto rounded-xl border border-line bg-white">
                    <table class="w-full min-w-[680px] text-left">
                        <thead class="border-b border-line text-sm text-ink-soft">
                            <tr>
                                <th scope="col" class="px-5 py-3 font-semibold">Horário</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Cliente</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Pratos</th>
                                <th scope="col" class="px-5 py-3 font-semibold">Alergias ou observações</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="item in meal.reservations" :key="item.id" class="border-b border-line align-top last:border-0">
                                <td class="px-5 py-3 font-semibold">{{ item.time }}</td>
                                <td class="px-5 py-3">{{ item.customer }}</td>
                                <td class="px-5 py-3">{{ item.items }}</td>
                                <td class="px-5 py-3 font-semibold">{{ item.notes }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </template>
        </section>
    </AppLayout>
</template>
