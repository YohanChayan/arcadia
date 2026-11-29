<script setup lang="ts">
/**
 * Site settings' first tab, and where its nav item lands. The section's other tabs are
 * site-wide; this one is per language — every language on one screen, whatever the screen's
 * language (ADR 0027), saved together.
 *
 * Two unrelated settings, so two panels, each a row per language rather than a form per
 * language: the price the landing page offers a guide at (per audience inside its language —
 * only `default` today; a country audience, Spanish for Venezuela or Mexico, would add a row
 * here and the server would learn to store it then), and how long a video step of a new guide
 * should take, the default its research prompt starts at.
 */
import { useForm } from '@inertiajs/vue3'
import PageHeader from '@/components/common/PageHeader.vue'
import EditorTitle from '@/components/editor/EditorTitle.vue'
import EditorBreadcrumb from '@/components/editor/EditorBreadcrumb.vue'
import SiteSettingsTabs from '@/components/editor/SiteSettingsTabs.vue'
import PriceField from '@/components/editor/settings/PriceField.vue'
import { Input } from '@/components/ui/input'
import { Button } from '@/components/ui/button'
import type { AudienceKey, Locale, LocaleSettingsRow, SettingsForm } from '@/types'

const props = defineProps<{
    // Each language's row, as the server keeps it.
    settings: Record<Locale, LocaleSettingsRow>;
}>()

const locales = Object.keys(props.settings) as Locale[]

// The audiences each language has. Only `default` until a country needs its own.
const audiencesOf = (_locale: Locale): AudienceKey[] => ['default']

const form = useForm<SettingsForm>(Object.fromEntries(locales.map(locale => {
    const { price, price_note, step_min_minutes, step_max_minutes } = props.settings[locale]

    return [locale, { audiences: { default: { price, price_note: price_note ?? '' } }, step_min_minutes, step_max_minutes }]
})) as SettingsForm)

// Errors come back keyed as the server knows them: `settings.{locale}.{field}`.
const errorFor = (locale: Locale, ...fields: string[]): string | undefined =>
    fields.map(field => form.errors[`settings.${locale}.${field}` as keyof typeof form.errors]).find(Boolean)

// The server keeps one row per language: its `default` audience's price and its step length.
const submit = () => form
    .transform(data => ({
        settings: Object.fromEntries(locales.map(locale => [locale, {
            ...data[locale].audiences.default,
            step_min_minutes: data[locale].step_min_minutes,
            step_max_minutes: data[locale].step_max_minutes,
        }])),
    }))
    .put(route('editor.settings.update'), { preserveScroll: true })

const languageName = (locale: Locale): string => `editor.common.language.names.${locale}`
</script>

<template>
    <EditorTitle :parts="[$t('editor.settings.title')]" />

    <div class="py-6">
        <EditorBreadcrumb :trail="[{ label: $t('editor.settings.title') }]" />

        <PageHeader :title="$t('editor.settings.title')" :description="$t('editor.settings.description')" />

        <SiteSettingsTabs active="host" />

        <p class="mb-4 max-w-prose text-sm text-ink-3">{{ $t('editor.settings.tabs.host_scope') }}</p>

        <form class="grid max-w-3xl gap-4" @submit.prevent="submit">
            <section class="panel p-6 sm:p-8" aria-labelledby="settings-price">
                <h2 id="settings-price" class="mt-0 mb-1 text-lg font-semibold text-ink">{{ $t('editor.settings.price') }}</h2>
                <p class="mt-0 mb-5 max-w-prose text-sm text-ink-3">{{ $t('editor.settings.price_hint') }}</p>

                <dl class="m-0 grid gap-4">
                    <template v-for="locale in locales" :key="locale">
                        <div v-for="audience in audiencesOf(locale)" :key="audience" :lang="locale"
                             class="grid gap-x-6 gap-y-1.5 sm:grid-cols-[9rem_1fr] sm:items-center">
                            <dt>
                                <label :for="`price-${locale}-${audience}`" class="flex items-center gap-2 text-sm font-medium text-ink">
                                    <span class="font-mono text-xs font-bold text-ink-3">{{ locale.toUpperCase() }}</span>
                                    {{ $t(languageName(locale)) }}
                                    <span v-if="audiencesOf(locale).length > 1" class="text-ink-3">· {{ $t(`editor.settings.audiences.${audience}`) }}</span>
                                </label>
                            </dt>
                            <dd class="m-0">
                                <PriceField v-model="form[locale].audiences[audience]" :id="`price-${locale}-${audience}`"
                                            :invalid="Boolean(errorFor(locale, 'price', 'price_note'))" />
                                <p v-if="errorFor(locale, 'price', 'price_note')" class="mt-1.5 mb-0 text-sm text-destructive">{{ errorFor(locale, 'price', 'price_note') }}</p>
                            </dd>
                        </div>
                    </template>
                </dl>
            </section>

            <section class="panel p-6 sm:p-8" aria-labelledby="settings-step">
                <h2 id="settings-step" class="mt-0 mb-1 text-lg font-semibold text-ink">{{ $t('editor.settings.step') }}</h2>
                <p class="mt-0 mb-5 max-w-prose text-sm text-ink-3">{{ $t('editor.settings.step_hint') }}</p>

                <dl class="m-0 grid gap-4">
                    <div v-for="locale in locales" :key="locale" :lang="locale"
                         class="grid gap-x-6 gap-y-1.5 sm:grid-cols-[9rem_1fr] sm:items-center">
                        <dt>
                            <label :for="`step-min-${locale}`" class="flex items-center gap-2 text-sm font-medium text-ink">
                                <span class="font-mono text-xs font-bold text-ink-3">{{ locale.toUpperCase() }}</span>
                                {{ $t(languageName(locale)) }}
                            </label>
                        </dt>
                        <dd class="m-0">
                            <div class="flex items-center gap-2 text-sm text-ink-2">
                                <span>{{ $t('editor.settings.step_from') }}</span>
                                <Input :id="`step-min-${locale}`" v-model="form[locale].step_min_minutes" type="number" inputmode="numeric" min="1" max="60" step="1"
                                       class="w-20 font-mono" :aria-invalid="errorFor(locale, 'step_min_minutes') ? 'true' : undefined" />
                                <span>{{ $t('editor.settings.step_to') }}</span>
                                <Input v-model="form[locale].step_max_minutes" type="number" inputmode="numeric" min="2" max="120" step="1"
                                       class="w-20 font-mono" :aria-label="$t('editor.settings.step_to')"
                                       :aria-invalid="errorFor(locale, 'step_max_minutes') ? 'true' : undefined" />
                                <span>{{ $t('editor.settings.step_minutes') }}</span>
                            </div>
                            <p v-if="errorFor(locale, 'step_min_minutes', 'step_max_minutes')" class="mt-1.5 mb-0 text-sm text-destructive">{{ errorFor(locale, 'step_min_minutes', 'step_max_minutes') }}</p>
                        </dd>
                    </div>
                </dl>
            </section>

            <div>
                <Button type="submit" variant="brand" size="lg" :disabled="form.processing">{{ $t('editor.settings.save') }}</Button>
            </div>
        </form>
    </div>
</template>
