<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The screens' language, on every request: the one this browser chose here, else Spanish
 * (`config('site.locales')`). Never the account's or the browser's. A guide's link then speaks the
 * guide's own (`GuidePageController`).
 */
class ResolveLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $chosen = session('locale');

        app()->setLocale(in_array($chosen, config('site.locales'), true) ? $chosen : config('site.default_locale'));

        return $next($request);
    }
}
