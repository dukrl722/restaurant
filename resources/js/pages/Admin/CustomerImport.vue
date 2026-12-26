<script setup lang="ts">
import { Link, useForm } from '@inertiajs/vue3'
import { computed } from 'vue'

import PrimaryButton from '../../Components/PrimaryButton.vue'
import AppLayout from '../../Layouts/AppLayout.vue'
import { t } from '../../lib/i18n'
import type { Category } from '../../types'

const props = defineProps<{ categories: Category[]; maxPeople: number }>()

const base = '/admin/customers'
const form = useForm<{ file: File | null }>({ file: null })
const lines = computed(() => Object.entries(form.errors).filter(([key]) => key.startsWith('lines.')))
const choose = (event: Event) => {
    form.file = (event.target as HTMLInputElement).files?.[0] ?? null
    form.clearErrors()
}
const columns = computed(() => [
    { name: t('Name'), help: t('Required.') },
    { name: t('Email'), help: t('Required. The invitation goes to this address.') },
    {
        name: t('Category'),
        help: t(':categories. If left blank, the person is added as a student.', {
            categories: props.categories.map((item) => item.name).join(', '),
        }),
    },
    { name: t('Registration number'), help: t('Required, except for visitors.') },
])
</script>

<template>
    <AppLayout :title="t('Import customers')">
        <section class="flex max-w-[720px] flex-col gap-4 rounded-xl border border-line bg-surface p-6">
            <h2 class="text-lg font-bold">{{ t('1. Prepare the spreadsheet') }}</h2>
            <p>{{ t('Put one person per line, with these titles in the first line:') }}</p>
            <dl class="flex flex-col gap-2">
                <div v-for="column in columns" :key="column.name" class="flex flex-col sm:flex-row sm:gap-4">
                    <dt class="font-semibold sm:w-44 sm:flex-none">{{ column.name }}</dt>
                    <dd class="text-ink-soft">{{ column.help }}</dd>
                </div>
            </dl>
            <p class="text-ink-soft">
                {{
                    t('If registration numbers start with zero, format the column as text so that the zeros are kept.')
                }}
            </p>
            <a
                href="/admin/customers/import-template"
                download
                class="flex min-h-11 items-center self-start font-semibold text-link"
                >{{ t('Download a blank template') }}</a
            >
        </section>
        <form
            class="flex max-w-[720px] flex-col gap-4 rounded-xl border border-line bg-surface p-6"
            @submit.prevent="form.post(`${base}/imports`)"
        >
            <h2 class="text-lg font-bold">{{ t('2. Send the file') }}</h2>
            <div class="flex flex-col gap-2">
                <label for="file" class="font-semibold">{{ t('CSV file') }}</label>
                <input
                    id="file"
                    type="file"
                    accept=".csv,.txt"
                    required
                    aria-describedby="file-help file-error"
                    :aria-invalid="Boolean(form.errors.file)"
                    class="min-h-[52px] w-full rounded-xl border bg-surface p-2 file:mr-4 file:min-h-9 file:cursor-pointer file:rounded-lg file:border-0 file:bg-muted file:px-4 file:font-semibold file:text-ink"
                    :class="form.errors.file ? 'border-danger' : 'border-line-strong'"
                    @change="choose"
                />
                <p id="file-help" class="text-[15px] text-ink-soft">
                    {{
                        t(
                            'In Excel or Google Sheets, save or download the spreadsheet as CSV. Up to :max people per file.',
                            { max: maxPeople },
                        )
                    }}
                </p>
                <div id="file-error" role="alert" class="flex flex-col gap-2 text-danger">
                    <p v-if="form.errors.file" class="font-semibold">{{ form.errors.file }}</p>
                    <ul v-if="lines.length" class="flex flex-col gap-1">
                        <li v-for="[key, message] in lines" :key="key">{{ message }}</li>
                    </ul>
                </div>
            </div>
            <p class="text-ink-soft">
                {{
                    t(
                        'If any line has a problem, no one is added. People already registered with the same email and registration number are left as they are.',
                    )
                }}
            </p>
            <div class="flex flex-wrap items-center gap-4">
                <PrimaryButton :disabled="form.processing">{{
                    form.processing ? t('Importing…') : t('Import and send invitations')
                }}</PrimaryButton>
                <Link :href="base" class="flex min-h-11 items-center font-semibold text-link">{{ t('Back') }}</Link>
            </div>
        </form>
    </AppLayout>
</template>
