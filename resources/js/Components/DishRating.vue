<script setup lang="ts">
import { useForm } from '@inertiajs/vue3'
import { ref } from 'vue'

import { t } from '../lib/i18n'
import type { RateableDish } from '../types'
import SecondaryButton from './SecondaryButton.vue'
import Stars from './Stars.vue'

const props = defineProps<{ item: RateableDish }>()

const editing = ref(!props.item.rating)
const form = useForm({ rating: props.item.rating, comment: props.item.comment ?? '' })
const save = () =>
    form.put(`/avaliacoes/${props.item.id}`, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => (editing.value = false),
    })
</script>

<template>
    <li class="flex flex-col gap-3 border-b border-line py-4 last:border-0">
        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
            <div>
                <h3 class="font-semibold">{{ item.dish }}</h3>
                <p class="text-[15px] text-ink-soft">{{ item.meal }}</p>
            </div>
            <div v-if="!editing" class="flex items-center gap-3">
                <Stars :rating="item.rating ?? 0" class="text-xl" />
                <SecondaryButton
                    :aria-label="t('Change the rating of :name', { name: item.dish })"
                    @click="editing = true"
                    >{{ t('Change') }}</SecondaryButton
                >
            </div>
        </div>
        <p v-if="!editing && item.comment" class="break-words">{{ item.comment }}</p>
        <form v-if="editing" class="flex flex-col gap-3" @submit.prevent="save">
            <fieldset class="relative">
                <legend class="sr-only">{{ t('Rating for :name', { name: item.dish }) }}</legend>
                <div class="flex">
                    <label
                        v-for="star in 5"
                        :key="star"
                        class="flex size-11 cursor-pointer items-center justify-center rounded-lg text-[32px] leading-none has-focus-visible:outline-2 has-focus-visible:outline-link"
                        :class="star <= (form.rating ?? 0) ? 'text-link' : 'text-ink-soft'"
                    >
                        <input
                            v-model="form.rating"
                            type="radio"
                            :name="`rating-${item.id}`"
                            :value="star"
                            class="sr-only"
                        />
                        <span aria-hidden="true">{{ star <= (form.rating ?? 0) ? '★' : '☆' }}</span>
                        <span class="sr-only">{{ t(':star of 5', { star }) }}</span>
                    </label>
                </div>
                <p v-if="form.errors.rating" role="alert" class="text-danger">{{ form.errors.rating }}</p>
            </fieldset>
            <template v-if="form.rating">
                <div class="flex flex-col gap-2">
                    <label :for="`comment-${item.id}`" class="font-semibold"
                        >{{ t('Comment') }} <span class="font-normal text-ink-soft">{{ t('(optional)') }}</span></label
                    >
                    <textarea
                        :id="`comment-${item.id}`"
                        v-model="form.comment"
                        rows="2"
                        maxlength="500"
                        class="w-full rounded-xl border border-line-strong bg-surface px-4 py-3"
                    />
                    <p v-if="form.errors.comment" role="alert" class="text-danger">{{ form.errors.comment }}</p>
                </div>
                <SecondaryButton type="submit" class="self-start" :disabled="form.processing">{{
                    t('Save rating')
                }}</SecondaryButton>
            </template>
        </form>
    </li>
</template>
