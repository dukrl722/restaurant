<script setup>
defineProps({ rating: { type: Number, required: true } });
</script>

<template>
    <span role="img" :aria-label="`Nota ${rating} de 5`" class="whitespace-nowrap">
        <span v-for="star in 5" :key="star" aria-hidden="true" :class="star <= rating ? 'text-leaf' : 'text-line-strong'">{{ star <= rating ? '★' : '☆' }}</span>
    </span>
</template>
