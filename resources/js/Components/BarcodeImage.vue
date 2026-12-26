<script setup lang="ts">
import { computed } from 'vue'

import { code128 } from '../lib/code128'

const props = defineProps<{ code: string; label: string }>()

const QUIET_ZONE = 10
const barcode = computed(() => code128(props.code))
const width = computed(() => barcode.value.width + QUIET_ZONE * 2)
</script>

<template>
    <svg
        role="img"
        :aria-label="label"
        :viewBox="`0 0 ${width} 60`"
        preserveAspectRatio="none"
        shape-rendering="crispEdges"
        class="h-40 w-full rounded-lg"
    >
        <rect :width="width" height="60" fill="#fff" />
        <rect
            v-for="bar in barcode.bars"
            :key="bar.x"
            :x="bar.x + QUIET_ZONE"
            y="5"
            :width="bar.width"
            height="50"
            fill="#000"
        />
    </svg>
</template>
