<script setup>
/**
 * A signed-in reader's shell on Arcadia — chosen by `shellFor` for "My guides", help, and a guide
 * the reader opens. One slim bar above the page: the mark, which leads to "My guides", then
 * "My guides", "Help", the screens' language and signing out; under it, the page as `PublicLayout`
 * would hold it. The bar is not sticky, so it never covers the guide's notes panel, which sticks to
 * the top.
 *
 * No language switch on a guide: it speaks the guide's own language (`GuidePageController`), so
 * switching there would change nothing on screen.
 */
import { computed } from 'vue'
import { router, usePage } from '@inertiajs/vue3'
import { BookOpen, LifeBuoy, LogOut } from '@lucide/vue'
import BrandMark from '@/components/BrandMark.vue'
import LanguageSwitch from '@/components/LanguageSwitch.vue'
import { Button } from '@/components/ui/button'

const page = usePage()

const links = [
    { key: 'my_guides', route: 'reader.home', icon: BookOpen },
    { key: 'help', route: 'reader.help', icon: LifeBuoy },
].map(link => ({ ...link, href: route(link.route, {}, false) }))

const current = href => page.url.split('?')[0] === href

const canSwitchLanguage = computed(() => page.component !== 'Guide')

const signOut = () => router.post(route('logout'))
</script>

<template>
    <header class="border-b border-rule">
        <nav class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3 sm:px-6" :aria-label="$t('reader.nav.label')">
            <Link :href="links[0].href" class="no-underline" :aria-label="$t('reader.nav.my_guides')">
                <BrandMark class="text-lg" />
            </Link>

            <div class="flex items-center gap-1">
                <Link v-for="link in links" :key="link.key" :href="link.href"
                      :aria-current="current(link.href) ? 'page' : undefined"
                      class="inline-flex items-center gap-1.5 rounded-md px-3 py-2 text-sm font-medium no-underline transition-colors"
                      :class="current(link.href) ? 'bg-hover text-ink' : 'text-ink-3 hover:bg-hover hover:text-ink'">
                    <component :is="link.icon" :size="15" aria-hidden="true" />
                    {{ $t(`reader.nav.${link.key}`) }}
                </Link>
                <LanguageSwitch v-if="canSwitchLanguage" class="mx-1" />
                <Button type="button" variant="ghost" size="icon-sm" :aria-label="$t('my_guides.sign_out')" :title="$t('my_guides.sign_out')" @click="signOut">
                    <LogOut :size="15" aria-hidden="true" />
                </Button>
            </div>
        </nav>
    </header>

    <!-- `overflow-x-clip`, as in `PublicLayout`: it crops sideways bleed without becoming a
         scroll container, so the guide's sticky notes panel still sticks to the screen. -->
    <main class="relative overflow-x-clip" role="main">
        <slot></slot>
    </main>
</template>
