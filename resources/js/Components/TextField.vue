<script setup>
import { computed, ref, useId } from 'vue';

defineOptions({ inheritAttrs: false });
const props = defineProps({
    label: { type: String, required: true },
    type: { type: String, default: 'text' },
    error: { type: String, default: '' },
    className: { type: String, default: '' },
});
const model = defineModel({ type: String, default: '' });

const id = useId();
const revealed = ref(false);
const isPassword = computed(() => props.type === 'password');
</script>

<template>
    <div class="flex min-w-0 flex-col gap-2" :class="className">
        <label :for="id" class="font-semibold">{{ label }}</label>
        <div class="relative">
            <input
                :id="id"
                v-model="model"
                v-bind="$attrs"
                :type="isPassword && revealed ? 'text' : type"
                :aria-invalid="Boolean(error)"
                :aria-describedby="error ? `${id}-error` : undefined"
                class="min-h-[52px] w-full rounded-xl border bg-white px-4 text-[17px]"
                :class="[error ? 'border-danger' : 'border-line-strong', { 'pr-24': isPassword }]"
            />
            <button
                v-if="isPassword"
                type="button"
                :aria-label="revealed ? 'Ocultar senha' : 'Mostrar senha'"
                class="absolute top-1 right-1 min-h-11 rounded-lg px-3 text-[15px] font-semibold text-leaf"
                @click="revealed = !revealed"
            >
                {{ revealed ? 'Ocultar' : 'Mostrar' }}
            </button>
        </div>
        <p v-if="error" :id="`${id}-error`" role="alert" class="text-danger">{{ error }}</p>
    </div>
</template>
