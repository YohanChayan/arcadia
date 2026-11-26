<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),

            'user' => fn () => $request->user()
                ? array_merge($request->user()->only('name', 'email', 'email_verified_at', 'approved_at'), [
                    // The role on the account's membership.
                    'role' => $request->user()->membershipRole()?->only([
                        'name',
                        'alias_number',
                        'alias',
                    ]),
                ])
                : null,

            'message' => fn () => [
                'success' => session('success'),
                'error' => session('error'),
            ],

            // Set once by a Google sign-in (`GoogleController`); the shell shows the offer.
            'offerPasskey' => fn () => (bool) session('offer_passkey'),

            // The screens' language, never the account's — a guide's link speaks the guide's own. A
            // closure, so it is read after the controller has had its say.
            'locale' => fn () => app()->getLocale(),

            // What a link to Arcadia previews as, for `SeoHead`: its social image in this language,
            // and Arcadia's name. A new artwork ships under a new file name, because platforms cache
            // a preview by URL; each is named by the month it was made (`og-arcadia-2026-11-*`).
            // The domain is `APP_URL`'s, never the request's — a mirror must not preview itself.
            'ogImage' => fn () => '/img/brand/og-arcadia-2026-11-'.app()->getLocale().'.jpg',
            'ogImageAlt' => fn () => __('landing.meta.image_alt'),
            'siteName' => 'Arcadia',
            'siteDomain' => parse_url(config('app.url'), PHP_URL_HOST) ?: '',

            // For the server render, which has no `@routes` script (`ssr.js`). Guests only: a
            // signed-in page is never server-rendered.
            'ziggy' => fn () => $request->user() ? null : [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ],

            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
