<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The language of the screens, chosen from a page's switch and kept in the session for every page
 * after. Back to the same page, now in that language.
 */
class LanguageController
{
    public function __invoke(Request $request): RedirectResponse
    {
        $locale = $request->validate(['locale' => ['required', Rule::in(config('site.locales'))]])['locale'];

        session(['locale' => $locale]);

        return back();
    }
}
