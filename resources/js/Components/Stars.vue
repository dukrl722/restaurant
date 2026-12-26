<script setup lang="ts">
import { t } from '../lib/i18n'

defineProps<{ rating: number }>()
</script>

<template>
    <span role="img" :aria-label="t('Rated :rating out of 5', { rating })" class="whitespace-nowrap">
        <span
            v-for="star in 5"
            :key="star"
            aria-hidden="true"
            :class="star <= rating ? 'text-link' : 'text-line-strong'"
            >{{ star <= rating ? '★' : '☆' }}</span
        >
    </span>
</template>
