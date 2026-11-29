<script setup>
/**
 * Which language's content a screen shows (ADR 0027): Spanish, English, or both. The server
 * preselects the screen's language; choosing here changes what is listed, never the screen's
 * words — that is the profile menu's switch.
 *
 * `totals` puts each language's count beside it; `withAll` off is for a screen that works in
 * one language at a time, such as the vocabulary or a new guide's form.
 */
import { Button } from '@/components/ui/button'

const props = defineProps({
    // 'es', 'en' or 'all'.
    modelValue: { type: String, required: true },
    // { es: 12, en: 8 }, or null for no counts.
    totals: { type: Object, default: null },
    withAll: { type: Boolean, default: true },
})

const emit = defineEmits(['update:modelValue'])

const LOCALES = ['es', 'en']

// Each language's tone, as the sidebar's switch had it: Spanish warm, English blue.
const TONES = {
    es: 'border-signal/40 bg-signal/15 text-signal hover:bg-signal/20',
    en: 'border-accent/40 bg-accent/15 text-accent hover:bg-accent/20',
    all: 'border-edge bg-raised text-ink',
}

const choose = value => { if (value !== props.modelValue) emit('update:modelValue', value) }

const total = locale => props.totals ? (locale === 'all'
    ? LOCALES.reduce((sum, each) => sum + (props.totals[each] ?? 0), 0)
    : props.totals[locale] ?? 0) : null
</script>

<template>
    <div role="group" :aria-label="$t('editor.common.language.label')" class="flex flex-wrap gap-1">
        <Button v-for="locale in withAll ? [...LOCALES, 'all'] : LOCALES" :key="locale" type="button" size="sm"
                variant="outline" :lang="locale === 'all' ? undefined : locale"
                :aria-pressed="modelValue === locale"
                :class="modelValue === locale ? TONES[locale] : 'border-rule text-ink-3'"
                @click="choose(locale)">
            <span v-if="locale !== 'all'" class="font-mono text-xs font-bold">{{ locale.toUpperCase() }}</span>
            <span>{{ locale === 'all' ? $t('editor.common.language.all') : $t(`editor.common.language.names.${locale}`) }}</span>
            <span v-if="total(locale) !== null" class="font-semibold tabular-nums">{{ total(locale) }}</span>
        </Button>
    </div>
</template>
