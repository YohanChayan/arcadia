<script setup>
/**
 * What a guide's link shows someone who may not read it (`GuidePageController`, ADR 0022): its
 * cover, title, level, category, goals, pitch and its stages' titles — what it is about and how it
 * is laid out, never what is in it — and what this visitor can do, by `state`:
 *
 * - `sign_in` — signed out: sign in to enroll, or to read it if it is theirs;
 * - `open` — an account it is not shared with, while it is open: ask to enroll, with a message;
 * - `pending` — they asked: the owner will write to them;
 * - `closed` — not open for enrollment;
 * - `removed` · `declined` — no access, and nothing to ask.
 *
 * No price: payment is arranged with the owner, outside Arcadia. The editor previews it as `open`
 * with `preview`, where nothing is sent.
 *
 * On a laptop the action sits in a sticky column beside the guide; on a phone it follows the title,
 * so what to do is never below the whole outline.
 */
import { computed } from 'vue'
import { router, useForm } from '@inertiajs/vue3'
import { transChoice } from 'laravel-vue-i18n'
import { ArrowLeft, Check, Eye, Hourglass, Layers, Lock, LogIn, LogOut, Send } from '@lucide/vue'
import SeoHead from '@/components/common/SeoHead.vue'
import HeroPhoto from '@/components/HeroPhoto.vue'
import { Button } from '@/components/ui/button'
import { Textarea } from '@/components/ui/textarea'

const props = defineProps({
    // { title, level, category, goals, pitch, stages: string[], cover: { url, width, height } | null }
    guide: { type: Object, required: true },
    state: { type: String, required: true },
    homeUrl: { type: String, required: true },
    signInUrl: { type: String, default: null },
    email: { type: String, default: null },
    myGuidesUrl: { type: String, default: null },
    accessUrl: { type: String, default: null },
    messageMax: { type: Number, default: 1000 },
    preview: { type: Boolean, default: false },
    pageTitle: String,
    metaDescription: String,
    noIndex: Boolean,
    ogImage: String,
    ogImageAlt: String,
    siteName: String,
    siteDomain: String,
})

const seo = computed(() => ({
    pageTitle: props.pageTitle,
    metaDescription: props.metaDescription,
    noIndex: props.noIndex,
    ogImage: props.ogImage,
    ogImageAlt: props.ogImageAlt,
    siteName: props.siteName,
    siteDomain: props.siteDomain,
}))

const form = useForm({ message: '' })

const ask = () => {
    if (props.preview || !props.accessUrl) {
        return
    }

    form.post(props.accessUrl, { preserveScroll: true })
}

// Sign out, then straight to the sign-in again, so they can pick the other Google account.
const otherAccount = () => router.post(route('logout'), {}, { onFinish: () => router.visit('/login') })

const noAccess = computed(() => ['removed', 'declined'].includes(props.state))

const stages = computed(() => props.guide.stages ?? [])
const stageCount = computed(() => transChoice('presentation.stages_count', stages.value.length, { count: stages.value.length }))
</script>

<template>
    <SeoHead v-bind="seo" />

    <div class="mx-auto max-w-6xl px-4 pb-20 pt-6 sm:px-6 sm:pt-10 lg:px-8">
        <p v-if="preview" class="mb-6 flex items-center gap-2 rounded-xl border border-accent/40 bg-raised-solid px-4 py-3 text-sm text-ink">
            <Eye :size="16" class="shrink-0 text-accent" aria-hidden="true" />
            {{ $t('presentation.preview') }}
        </p>

        <a :href="homeUrl" class="mb-5 inline-flex items-center gap-1.5 text-sm text-ink-3 no-underline hover:text-accent">
            <ArrowLeft :size="14" aria-hidden="true" />
            {{ $t('presentation.back') }}
        </a>

        <!-- One column on a phone — cover, title, action, goals, stages; on a laptop the action
             takes a sticky column of its own beside the guide. -->
        <div class="grid grid-cols-1 gap-8 lg:grid-cols-[minmax(0,1fr)_22rem] lg:gap-x-12 lg:gap-y-10">
            <div class="lg:col-start-1 lg:row-start-1">
                <!-- The cover, or Arcadia's own photograph until the owner uploads one. -->
                <div class="relative aspect-[16/9] overflow-hidden rounded-2xl border border-rule">
                    <img v-if="guide.cover" :src="guide.cover.url" :width="guide.cover.width" :height="guide.cover.height" alt=""
                         class="absolute inset-0 block size-full object-cover">
                    <HeroPhoto v-else />
                </div>

                <header class="mt-6 sm:mt-8">
                    <p class="m-0 flex flex-wrap items-center gap-2 text-xs">
                        <span v-if="guide.category" class="rounded-full border border-accent/30 px-2.5 py-1 font-mono uppercase tracking-widest text-accent">{{ guide.category }}</span>
                        <span class="rounded-full border border-rule px-2.5 py-1 font-mono uppercase tracking-widest text-ink-3">{{ guide.level }}</span>
                        <span v-if="stages.length" class="inline-flex items-center gap-1.5 rounded-full border border-rule px-2.5 py-1 font-mono uppercase tracking-widest text-ink-3">
                            <Layers :size="12" aria-hidden="true" />
                            {{ stageCount }}
                        </span>
                    </p>
                    <h1 class="mt-3 mb-0 font-display text-3xl font-bold leading-tight text-balance text-ink sm:text-4xl lg:text-5xl">{{ guide.title }}</h1>
                    <p v-if="guide.pitch" class="mt-4 mb-0 max-w-prose text-base leading-relaxed whitespace-pre-line text-ink-2 sm:text-lg">{{ guide.pitch }}</p>
                </header>
            </div>

            <!-- What this visitor can do. -->
            <aside class="lg:col-start-2 lg:row-span-2 lg:row-start-1">
                <section class="panel p-6 lg:sticky lg:top-6" :class="noAccess ? '' : 'border-accent/30'">
                    <template v-if="state === 'sign_in'">
                        <h2 class="m-0 font-display text-xl font-semibold text-ink">{{ $t('presentation.sign_in.title') }}</h2>
                        <p class="mt-2 mb-0 text-sm text-ink-3">{{ $t('presentation.sign_in.body') }}</p>
                        <a :href="signInUrl" class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-full bg-accent px-5 py-3 text-sm font-semibold text-on-accent no-underline">
                            <LogIn :size="16" aria-hidden="true" />
                            {{ $t('presentation.sign_in.action') }}
                        </a>
                    </template>

                    <form v-else-if="state === 'open'" @submit.prevent="ask">
                        <h2 class="m-0 font-display text-xl font-semibold text-ink">{{ $t('presentation.open.title') }}</h2>
                        <p class="mt-2 mb-4 text-sm text-ink-3">{{ $t('presentation.open.body') }}</p>
                        <Textarea v-model="form.message" rows="3" :maxlength="messageMax" :disabled="preview"
                                  :placeholder="$t('presentation.open.message_placeholder')" :aria-label="$t('presentation.open.message')" />
                        <p v-if="form.errors.message" class="mt-1 mb-0 text-xs text-danger">{{ form.errors.message }}</p>
                        <Button type="submit" variant="brand" size="cta" class="mt-4 w-full" :disabled="form.processing || preview">
                            <Send :size="16" aria-hidden="true" />
                            {{ $t('presentation.open.action') }}
                        </Button>
                        <p class="mt-3 mb-0 text-xs text-ink-4">{{ $t('presentation.open.hint') }}</p>
                    </form>

                    <div v-else class="flex items-start gap-3" role="status">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-raised-solid text-accent">
                            <Hourglass v-if="state === 'pending' || state === 'closed'" :size="18" aria-hidden="true" />
                            <Lock v-else :size="18" aria-hidden="true" />
                        </span>
                        <div class="min-w-0">
                            <h2 class="m-0 font-display text-lg font-semibold text-ink">{{ $t(`presentation.${state}.title`) }}</h2>
                            <p class="mt-1 mb-0 text-sm text-ink-3">{{ $t(`presentation.${state}.body`) }}</p>
                        </div>
                    </div>

                    <!-- Which account this is — most often the wrong one of several Google accounts. -->
                    <div v-if="email" class="mt-6 flex flex-col gap-2 border-t border-rule pt-4 text-xs text-ink-4">
                        <span class="min-w-0 truncate">{{ $t('presentation.signed_in_as', { email }) }}</span>
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
                            <a v-if="myGuidesUrl" :href="myGuidesUrl" class="text-ink-3 no-underline hover:text-accent">{{ $t('presentation.my_guides') }}</a>
                            <button type="button" class="inline-flex items-center gap-1 text-ink-3 hover:text-accent" @click="otherAccount">
                                <LogOut :size="12" aria-hidden="true" />
                                {{ $t('presentation.other_account') }}
                            </button>
                        </div>
                    </div>
                </section>
            </aside>

            <div class="flex flex-col gap-10 lg:col-start-1 lg:row-start-2">
                <section v-if="guide.goals.length" aria-labelledby="presentation-goals">
                    <h2 id="presentation-goals" class="m-0 font-display text-xl font-semibold text-ink">{{ $t('presentation.goals') }}</h2>
                    <ul class="m-0 mt-4 grid grid-cols-1 gap-3 p-0 sm:grid-cols-2">
                        <li v-for="goal in guide.goals" :key="goal" class="flex list-none items-start gap-2.5 rounded-xl border border-rule bg-raised-solid px-4 py-3 text-sm text-ink-2 sm:text-base">
                            <Check :size="18" class="mt-0.5 shrink-0 text-accent" aria-hidden="true" />
                            {{ goal }}
                        </li>
                    </ul>
                </section>

                <!-- The stages' titles only: the guide's outline, never what is in it. -->
                <section v-if="stages.length" aria-labelledby="presentation-stages">
                    <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                        <h2 id="presentation-stages" class="m-0 font-display text-xl font-semibold text-ink">{{ $t('presentation.stages') }}</h2>
                        <span class="font-mono text-xs uppercase tracking-widest text-ink-4">{{ stageCount }}</span>
                    </div>
                    <ol class="m-0 mt-4 p-0">
                        <li v-for="(title, index) in stages" :key="index" class="relative flex list-none gap-4 pb-5 last:pb-0">
                            <!-- The line joining one stage to the next. -->
                            <span v-if="index < stages.length - 1" class="absolute left-4 top-9 bottom-0 w-px -translate-x-1/2 bg-rule" aria-hidden="true"></span>
                            <span class="relative flex size-8 shrink-0 items-center justify-center rounded-full border border-accent/40 bg-raised-solid font-mono text-xs font-semibold text-accent">
                                {{ index + 1 }}
                            </span>
                            <span class="min-w-0 pt-1 text-base font-medium leading-snug text-ink break-words">{{ title }}</span>
                        </li>
                    </ol>
                </section>
            </div>
        </div>
    </div>
</template>
