<script setup>
/**
 * A new guide, in the language chosen at the top (ADR 0027) — preselected to the list's, else the
 * screen's. Its categories, topics and phrases are that language's, so choosing another reloads
 * the form with them; do it before filling it in.
 */
import { router } from '@inertiajs/vue3'
import LocaleFilter from '@/components/editor/LocaleFilter.vue'
import PageHeader from '@/components/common/PageHeader.vue'
import EditorTitle from '@/components/editor/EditorTitle.vue'
import EditorBreadcrumb from '@/components/editor/EditorBreadcrumb.vue'
import GuideForm from '@/components/editor/GuideForm.vue'

defineProps({
    // The new guide's language; `locale` is the screen's.
    contentLocale: { type: String, required: true },
    levels: { type: Array, required: true },
    statuses: { type: Array, required: true },
    categories: { type: Array, required: true },
    topics: { type: Array, required: true },
    phrases: { type: Array, default: () => [] },
    moments: { type: Array, default: () => [] },
})

const chooseLocale = locale => router.get(route('editor.guides.create'), { locale })
</script>

<template>
    <EditorTitle :parts="[$t('editor.guides.new')]" />

    <div class="py-6">
        <EditorBreadcrumb :trail="[{ label: $t('editor.guides.title'), route: 'guides.index' }, { label: $t('editor.guides.new') }]" />

<PageHeader :title="$t('editor.guides.new')" />
        <LocaleFilter :model-value="contentLocale" :with-all="false" class="mb-6" @update:model-value="chooseLocale" />
        <GuideForm :key="contentLocale" v-bind="$props" :locale="contentLocale" :submit-label="$t('editor.guides.save')" />
    </div>
</template>
