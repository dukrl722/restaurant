<script setup lang="ts">
import { Head } from '@inertiajs/vue3'

import PlateIllustration from '../Components/PlateIllustration.vue'
import ThemeToggle from '../Components/ThemeToggle.vue'
import { t } from '../lib/i18n'

defineProps<{ title: string }>()
</script>

<template>
    <Head :title="title" />
    <div class="flex min-h-screen flex-col bg-surface lg:flex-row">
        <div
            class="flex flex-col justify-between gap-3 bg-leaf-dark p-6 text-white lg:w-1/2 lg:gap-6 lg:px-12 lg:py-10"
        >
            <div class="flex items-center justify-between gap-3">
                <div class="font-display text-[22px] font-bold">{{ $page.props.appName }}</div>
                <ThemeToggle />
            </div>
            <PlateIllustration class="hidden w-full max-w-[460px] self-center lg:block" />
            <p class="font-display text-[28px] leading-[1.12] font-bold text-balance lg:text-[38px]">
                {{ t('Reserve your lunch and dinner.') }}
            </p>
        </div>
        <main class="flex justify-center px-6 py-8 lg:w-1/2 lg:items-center lg:px-8 lg:py-12">
            <div class="flex w-full max-w-[400px] flex-col gap-6">
                <h1 class="font-display text-4xl leading-[1.15] font-bold">{{ title }}</h1>
                <slot />
            </div>
        </main>
    </div>
</template>
