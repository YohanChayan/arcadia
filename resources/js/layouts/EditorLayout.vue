<script setup>
/**
 * Arcadia's signed-in surface — the owner's editor — chosen by `shellFor` for any
 * `editor/*` page. The same frame as every dashboard (`DashboardShell`), with its own
 * nav, its brand leading to the editor, and no theme control: Arcadia is
 * dark only. One editor, at `/editor`, in the UI language: its words and the guides, requests and
 * settings it lists. The language is switched from the profile menu (`ShellSidebar`).
 *
 * **Slate navy** (2026-10-15, after two greens read as too green): the layout marks `<html>` `data-surface="editor"` while it is
 * mounted, and `app.css` moves the ground and surfaces there. On `<html>`, not on this frame, so
 * dialogs and popovers — teleported to `<body>` — wear it too. The editor is never server-rendered
 * (`disable-ssr`), so nothing paints before the mark is set. Its brand is Arcadia's mark.
 */
import { onBeforeUnmount, onMounted } from 'vue'
import { House, BookOpen, Bot, Inbox, ScrollText, Settings2, Tags, Users } from '@lucide/vue'
import DashboardShell from '@/components/chrome/DashboardShell.vue'
import BrandMark from '@/components/BrandMark.vue'

onMounted(() => { document.documentElement.dataset.surface = 'editor' })
onBeforeUnmount(() => { delete document.documentElement.dataset.surface })

const base = '/editor'

const nav = [
    { key: 'home', route: 'editor.home', match: base, exact: true, icon: House },
    { key: 'guides', route: 'editor.guides.index', match: `${base}/guides`, icon: BookOpen },
    { key: 'prompts', route: 'editor.prompts.index', match: `${base}/prompts`, icon: ScrollText },
    { key: 'inquiries', route: 'editor.inquiries.index', match: `${base}/requests`, icon: Inbox },
    { key: 'readers', route: 'editor.readers.directory', match: `${base}/readers`, icon: Users },
    { key: 'vocabulary', route: 'editor.vocabulary.index', match: `${base}/vocabulary`, icon: Tags },
    { key: 'assistant', route: 'editor.assistant.index', match: `${base}/assistant`, icon: Bot },
    { key: 'settings', route: 'editor.settings.edit', match: `${base}/settings`, icon: Settings2 },
]
</script>

<template>
    <DashboardShell :nav="nav" nav-label="editor.nav.label" item-labels="editor.nav.items"
                    :home-href="route('editor.home')">
        <template #brand><BrandMark class="text-xl" /></template>
        <slot />
    </DashboardShell>
</template>
