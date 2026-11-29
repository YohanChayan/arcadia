<?php

namespace App\Http\Controllers\Editor;

use App\Http\Requests\SettingsRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Every language's settings on one screen, whatever the screen's language (ADR 0027): the price
 * the landing page offers a guide at, the note shown beside it, and how long a guide's step should
 * take to watch. One `guide_settings` row per language; the screen groups each language's by
 * audience, of which there is one, `default`, today.
 */
class SettingsController
{
    public function edit(): Response
    {
        return Inertia::render('editor/settings/Edit', [
            'settings' => collect(config('site.locales'))->mapWithKeys(fn (string $locale) => [
                $locale => Setting::forLocale($locale)->only(SettingsRequest::FIELDS),
            ]),
        ]);
    }

    public function update(SettingsRequest $request): RedirectResponse
    {
        foreach ($request->perLocale() as $locale => $fields) {
            Setting::forLocale($locale)->fill([
                'price' => $fields['price'] ?? 0,
                // Blank clears it: the note is shown only when there is one.
                'price_note' => filled($fields['price_note'] ?? null) ? trim($fields['price_note']) : null,
                ...array_intersect_key($fields, array_flip(['step_min_minutes', 'step_max_minutes'])),
            ])->save();
        }

        return back()->with('success', __('editor.settings.flash.saved'));
    }
}
