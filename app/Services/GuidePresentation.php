<?php

namespace App\Services;

use App\Models\Guide;

/**
 * What the guide's link shows someone who may not read it (ADR 0022): its cover, title, level,
 * category, goals, pitch and its stages' titles — what it is about and how it is laid out, never
 * what is in it. No section, no stage's goal, card or item, no greeting, no readers, no price.
 * Its preview is the guide's own share card, and it is never indexed.
 */
class GuidePresentation
{
    /** @return array<string, mixed> */
    public function present(Guide $guide): array
    {
        $guide->loadMissing('category');
        $cover = $guide->cover();

        return [
            'guide' => [
                'title' => $guide->title,
                'level' => $guide->level->label(),
                'category' => $guide->category?->name,
                'goals' => $guide->goals ?? [],
                'pitch' => $guide->pitch,
                'cover' => $cover?->toPage('hero'),
                // The titles alone, of the version its readers read; the editor's preview of a
                // guide never released shows the one being written.
                'stages' => ($guide->releasedVersion() ?? $guide->latestVersion())->stages()->pluck('title')->all(),
            ],
            'homeUrl' => route('home', absolute: false),
            'pageTitle' => $guide->title.' · Arcadia',
            'metaDescription' => $guide->pitch
                ? (string) str($guide->pitch)->squish()->limit(160)
                : __('landing.meta.description'),
            // Shared by link, not yet listed: nothing here for a search engine.
            'noIndex' => true,
            'canonicalUrl' => route('guide', $guide->link_token),
            // A shared link previews as this guide once it has a cover; Arcadia's own image until then.
            ...($cover ? ['ogImage' => $cover->url('share'), 'ogImageAlt' => $guide->title] : []),
        ];
    }
}
