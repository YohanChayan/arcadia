<script setup>
/**
 * The way to the screens in Arcadia's other language, on the public pages' bars and the reader's: it
 * keeps the page and changes the language every page after speaks (`language`, kept in the session).
 * No URL carries a language, so there is no other-language address to link to. The editor's profile
 * menu has its own entry to the same switch (`ShellSidebar`).
 */
import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { Languages } from '@lucide/vue'

const page = usePage()
const other = computed(() => (page.props.locale === 'es' ? 'en' : 'es'))
</script>

<template>
    <Link :href="route('language')" method="put" :data="{ locale: other }" as="button" preserve-scroll :lang="other"
          class="chip no-underline transition-colors hover:text-ink" :aria-label="$t('common.language_switch')">
        <Languages :size="14" aria-hidden="true" />
        <span class="hidden sm:inline">{{ $t('common.language_switch') }}</span>
    </Link>
</template>
