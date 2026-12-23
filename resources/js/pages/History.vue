<script setup>
import { Link } from '@inertiajs/vue3';
import BalanceTable from '../Components/BalanceTable.vue';
import Pagination from '../Components/Pagination.vue';
import AppLayout from '../Layouts/AppLayout.vue';

defineProps({
    type: { type: String, default: null },
    types: { type: Array, required: true },
    entries: { type: Object, required: true },
});
</script>

<template>
    <AppLayout title="Histórico">
        <nav aria-label="Filtrar por tipo" class="flex flex-wrap gap-2">
            <Link
                v-for="item in [{ key: null, name: 'Todos' }, ...types]"
                :key="item.key"
                :href="item.key ? `/historico?tipo=${item.key}` : '/historico'"
                :aria-current="item.key === type ? 'true' : undefined"
                class="flex min-h-11 items-center rounded-[10px] border border-line bg-white px-4 font-semibold aria-[current=true]:border-leaf aria-[current=true]:bg-leaf aria-[current=true]:text-white"
            >
                {{ item.name }}
            </Link>
        </nav>
        <BalanceTable v-if="entries.data.length" :entries="entries.data" />
        <p v-else class="rounded-xl border border-line bg-white p-6">Nenhum movimento por aqui.</p>
        <Pagination :page="entries" />
    </AppLayout>
</template>
