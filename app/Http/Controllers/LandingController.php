<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Arcadia's home: what a guide is, how one is made, and how to ask for one — a popup that
 * posts to `inquiryUrl` and lands in the editor. Anyone may ask; a signed-in visitor with a
 * verified email is the `requester`, whose account the popup shows it will record. Not indexed for now: Arcadia has no SEO
 * yet (decided 2026-10-13).
 */
class LandingController
{
    public function __invoke(Request $request): Response
    {

        return Inertia::render('Landing', [
            'pageTitle' => __('landing.meta.title'),
            'metaDescription' => __('landing.meta.description'),
            'noIndex' => true,
            'canonicalUrl' => route('home'),
            'inquiryUrl' => route('inquiry', absolute: false),
            'catalogueUrl' => route('catalogue', absolute: false),
            'requester' => $request->user()?->hasVerifiedEmail() ? $request->user()->only('name', 'email') : null,
            // None at all when the owner set no price: the page states only what a guide is.
            ...$this->price(Setting::forLocale(app()->getLocale())),
            'privacyUrl' => route('privacy', absolute: false),
            'contactEmail' => config('site.contact_email'),
            'loginUrl' => '/login',
        ]);
    }

    /** The price as the page states it, and its note — both null when there is no price. */
    private function price(Setting $setting): array
    {
        return [
            'price' => $setting->hasPrice() ? $setting->priceLabel() : null,
            'priceNote' => $setting->hasPrice() ? $setting->price_note : null,
        ];
    }
}
