<?php

namespace App\Http\Controllers;

use App\Models\Guide;
use App\Models\Setting;
use App\Services\ContentLocale;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The catalogue (ADR 0023): the guides anyone may ask for, newest first — the screen's language's
 * unless the visitor asks for the other's or both (`?locale=`, `ContentLocale`, ADR 0027) — each
 * card opening the guide's presentation — what it is about, never what is in it. A card carries
 * no more than the presentation shows. Grouped by category, chosen on the page. A guide not
 * there is asked for from the same popup as on the landing page.
 *
 * Not indexed yet, as the presentations it links to are not (ADR 0022).
 */
class CatalogueController
{
    public function __invoke(Request $request): Response
    {
        $locale = ContentLocale::fromRequest($request);

        $guides = $locale->scope(Guide::query()->listed())
            ->with(['category', 'images'])
            ->latest()
            ->get();

        // The price is the screen's language's whatever is listed: it is hidden for now, and will
        // follow the audience (Venezuela, Mexico, …) when there is one.
        $setting = Setting::forLocale(app()->getLocale());

        return Inertia::render('Catalogue', [
            'guides' => $guides->map(fn (Guide $guide) => [
                'url' => route('guide', $guide->link_token, false),
                'title' => $guide->title,
                'locale' => $guide->locale,
                'category' => $guide->category_id,
                'goals' => $guide->goals ?? [],
                'pitch' => $guide->pitch,
                'cover' => $guide->cover()?->toPage('share'),
            ]),
            // Only the categories something is listed in, so no chip filters down to nothing.
            'categories' => $guides->pluck('category')->filter()->unique('id')->sortBy('name')
                ->map(fn ($category) => ['id' => $category->id, 'name' => $category->name])->values(),
            // The language listed, 'es', 'en' or 'all'; `locale` is the screen's.
            'contentLocale' => $locale->value(),
            // Every language's listed total, so each choice says how many it would show.
            'localeTotals' => Guide::query()->listed()->toBase()->selectRaw('locale, count(*) as total')->groupBy('locale')->pluck('total', 'locale'),
            'pageTitle' => __('catalogue.meta.title'),
            'metaDescription' => __('catalogue.meta.description'),
            'noIndex' => true,
            'canonicalUrl' => route('catalogue'),
            'homeUrl' => route('home', absolute: false),
            'inquiryUrl' => route('inquiry', absolute: false),
            'requester' => $request->user()?->hasVerifiedEmail() ? $request->user()->only('name', 'email') : null,
            'contactEmail' => config('site.contact_email'),
            // What the request popup says a guide costs, as the landing page says it.
            'price' => $setting->hasPrice() ? $setting->priceLabel() : null,
            'priceNote' => $setting->hasPrice() ? $setting->price_note : null,
        ]);
    }
}
