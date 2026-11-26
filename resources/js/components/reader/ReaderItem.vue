<script setup>
/**
 * One line of the guide: its title, what it opens — a video or playlist that plays here on request,
 * a site, or the guide's own words — and a wide button under it that marks it complete. A line
 * whose source has gone says so and offers nothing broken.
 *
 * A clip's "next", at its end, ticks the line and asks the page for the one after it — which may be
 * in a folded stage, to open, or a locked one, to stop at.
 *
 * A video with a quick check (`QuickCheck`, under it) is ticked only by answering it: its complete button
 * and its clip's "next" take the reader to the questions instead, until they are answered right.
 * Unticking it is still theirs to do.
 *
 * In a locked stage (`locked`) it is shown, not used: its complete button and its questions are disabled —
 * as in the owner's read-only view of a reader, where it also marks a line the reader has notes on.
 *
 * For a signed-in reader, its notes: a row under the line — under the video, never over it — with
 * how many there are at one edge and "add a note" at the other. Either opens them: in the side
 * panel on a wide screen, in a sheet on a phone (`useGuideNotes`).
 */
import { computed, inject, ref } from 'vue'
import { Circle, CircleCheck, ExternalLink, NotebookPen, Plus } from '@lucide/vue'
import VideoEmbed from './VideoEmbed.vue'
import QuickCheck from './QuickCheck.vue'
import { clipLabel as describeClip } from '@/lib/clock.js'

const props = defineProps({
    item: { type: Object, required: true },
    done: { type: Boolean, default: false },
    locked: { type: Boolean, default: false },
})

const emit = defineEmits(['toggle', 'next'])

const asks = computed(() => props.item.activity?.family === 'quick_check' && props.item.activity.questions?.length > 0)

// The questions, brought into view: what ticks a line that asks.
const line = ref(null)
const toQuestions = () => line.value?.querySelector('[data-quick-check]')?.scrollIntoView({ behavior: 'smooth', block: 'center' })

const tap = () => (asks.value && !props.done ? toQuestions() : emit('toggle'))

// The clip is watched: done, and on to the next line of the guide, wherever the page finds it —
// or, for a line that asks, on to its questions.
const next = () => {
    if (asks.value && !props.done) {
        toQuestions()

        return
    }

    if (!props.done) {
        emit('toggle')
    }

    emit('next')
}

const isYoutube = computed(() => ['youtube_video', 'youtube_playlist'].includes(props.item.kind))
const isLink = computed(() => isYoutube.value || props.item.kind === 'external_site')

// Which part of the video plays, said before the reader commits to it.
const clipLabel = computed(() => describeClip(props.item.clip?.start, props.item.clip?.end))

const progress = inject('guideProgress', null)
const readOnly = computed(() => Boolean(progress?.readOnly))
const noteMarks = inject('guideNoteMarks', new Set())
const hasNotes = computed(() => noteMarks.has(`item:${props.item.key}`))

const notes = inject('guideNotes', null)
const target = computed(() => ({ kind: 'item', key: props.item.key }))
const noteCount = computed(() => notes?.countFor(target.value) ?? 0)
</script>

<template>
    <li ref="line" :id="`line-${item.key}`" :data-guide-line="item.key" class="flex list-none scroll-mt-24 gap-3 py-3">
        <!-- Its id is the anchor "Continue" opens the guide at: Inertia scrolls to it on load, and to
             the top when nothing has the id. -->
        <div class="min-w-0 flex-1">
            <p class="m-0 font-medium" :class="done ? 'text-guide-ink-soft line-through decoration-guide-rule' : 'text-guide-ink'">{{ item.title }}</p>
            <!-- The owner's view of a reader: where they wrote a note, never what it says. -->
            <p v-if="hasNotes" class="mt-0.5 mb-0 inline-flex items-center gap-1 text-xs text-guide-accent">
                <NotebookPen :size="12" aria-hidden="true" />
                {{ $t('reader.has_notes') }}
            </p>
            <p v-if="clipLabel" class="mt-0.5 mb-0 font-mono text-xs text-guide-ink-soft">{{ clipLabel }}</p>
            <p v-if="item.hint" class="mt-0.5 mb-0 text-sm text-guide-ink-soft">{{ item.hint }}</p>
            <p v-if="item.body" class="mt-1 mb-0 whitespace-pre-line text-sm text-guide-ink">{{ item.body }}</p>

            <p v-if="!item.is_available" class="mt-2 mb-0 text-sm text-guide-ink-soft italic">{{ $t('reader.unavailable') }}</p>

            <template v-else-if="isLink">
                <VideoEmbed v-if="item.embed" :embed="item.embed" :title="item.title" @next="next" />
                <a v-if="item.url" :href="item.url" target="_blank" rel="noopener noreferrer"
                   class="mt-2 inline-flex items-center gap-1.5 text-sm font-medium text-guide-accent no-underline hover:underline">
                    <ExternalLink :size="14" aria-hidden="true" />
                    {{ isYoutube ? $t('reader.open_youtube') : $t('reader.open_site') }}
                </a>
                <QuickCheck v-if="asks" :line-key="item.key" :questions="item.activity.questions" :done="done" :locked="locked" @next="emit('next')" />
            </template>

            <button type="button" role="checkbox" :aria-checked="done" :aria-label="`${$t('reader.mark_done')}: ${item.title}`"
                    class="mt-3 flex w-full items-center justify-center gap-2 rounded-xl border-2 px-4 py-3 text-sm font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-50"
                    :class="done ? 'border-guide-done bg-guide-done text-guide-on-accent' : 'border-guide-accent text-guide-accent hover:bg-guide-accent/10'"
                    :disabled="locked || readOnly" @click="tap">
                <CircleCheck v-if="done" :size="20" :stroke-width="2.5" aria-hidden="true" />
                <Circle v-else :size="20" :stroke-width="2.5" aria-hidden="true" />
                {{ done ? $t('reader.completed') : asks ? $t('reader.answer_to_complete') : $t('reader.mark_done') }}
            </button>

            <div v-if="notes?.enabled" class="mt-2 flex items-center justify-between gap-3 text-xs">
                <button type="button" class="inline-flex items-center gap-1.5 rounded-full py-1 text-guide-ink-soft hover:text-guide-accent"
                        :class="noteCount ? 'font-semibold text-guide-ink' : ''" @click="notes.open(target)">
                    <NotebookPen :size="13" aria-hidden="true" />
                    {{ $t('reader.notes.title') }}
                    <span v-if="noteCount" class="rounded-full bg-guide-accent px-1.5 font-mono text-[11px] leading-4 font-semibold text-guide-on-accent">{{ noteCount }}</span>
                </button>
                <button type="button" class="inline-flex items-center gap-1 rounded-full border border-guide-rule px-2.5 py-1 text-guide-ink hover:border-guide-accent"
                        :aria-label="`${$t('reader.notes.add')}: ${item.title}`" @click="notes.open(target)">
                    <Plus :size="13" aria-hidden="true" />
                    {{ $t('reader.notes.add_short') }}
                </button>
            </div>
        </div>
    </li>
</template>
