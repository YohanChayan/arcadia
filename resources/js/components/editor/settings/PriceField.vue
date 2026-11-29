<script setup lang="ts">
/**
 * One audience's price as a single field: the dollar amount and the short note the landing page
 * shows beside it (`BCV`), in one box, with how it will read on the landing page next to it.
 * Nothing is charged through the site; it only states the price.
 */
import Price from '@/components/landing/Price.vue'
import type { AudienceSettings } from '@/types'

defineProps<{
    id: string;
    invalid: boolean;
}>()

const settings = defineModel<AudienceSettings>({ required: true })
</script>

<template>
    <div class="flex flex-wrap items-center gap-3">
        <div class="flex h-9 w-56 items-center overflow-hidden rounded-md border border-input bg-transparent shadow-xs transition-[color,box-shadow] focus-within:border-ring focus-within:ring-[3px] focus-within:ring-ring/50"
             :class="{ 'border-destructive ring-destructive/20': invalid }">
            <span class="pl-3 font-mono text-ink-3" aria-hidden="true">$</span>
            <input :id="id" v-model="settings.price" type="number" inputmode="decimal" min="0" max="999" step="0.01"
                   class="h-full w-full min-w-0 bg-transparent px-1.5 font-mono text-sm outline-none"
                   :aria-label="$t('editor.settings.price_amount')" :aria-invalid="invalid ? 'true' : undefined">
            <input v-model="settings.price_note" type="text" maxlength="24" autocomplete="off"
                   class="h-full w-20 flex-none border-l border-input bg-transparent px-2 font-mono text-sm uppercase outline-none placeholder:normal-case placeholder:text-ink-3"
                   :placeholder="$t('editor.settings.price_note_placeholder')" :aria-label="$t('editor.settings.price_note')">
        </div>
        <!-- How it reads on the landing page. -->
        <Price v-if="Number(settings.price) > 0" :amount="`$${Number(settings.price)}`" :note="settings.price_note.trim() || undefined"
               class="text-2xl" aria-hidden="true" />
        <span v-else class="text-sm text-ink-3">{{ $t('editor.settings.price_hidden') }}</span>
    </div>
</template>
