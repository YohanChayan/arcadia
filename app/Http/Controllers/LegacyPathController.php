<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The addresses Arcadia had while the URL carried the language — `/es`, `/en/editor/guides`,
 * `/es/mis-guias`, `/guia/{token}`, `/privacidad` — each a permanent redirect to its page, so a
 * link already mailed or shared keeps working. The language it carried is applied first. Only pages: a form posted to an old
 * address came from a page loaded before the change, and is not worth a path of its own.
 */
class LegacyPathController
{
    /** The translated first segments under `/es` · `/en`, by the path they became. */
    private const SECTIONS = [
        'guias' => 'guides', 'guides' => 'guides',
        'mis-guias' => 'my-guides', 'my-guides' => 'my-guides',
        'ayuda' => 'help', 'help' => 'help',
        'dispositivos' => 'devices', 'devices' => 'devices',
        'editor' => 'editor',
    ];

    public function localized(Request $request, string $locale, string $path = ''): RedirectResponse
    {
        $segments = explode('/', $path, 2);
        $section = self::SECTIONS[$segments[0]] ?? ($path === '' ? '' : abort(404));

        session(['locale' => $locale]);

        return $this->moved($request, '/'.ltrim($section.'/'.($segments[1] ?? ''), '/'));
    }

    public function guide(Request $request, string $token): RedirectResponse
    {
        return $this->moved($request, route('guide', $token, false));
    }

    public function privacy(Request $request): RedirectResponse
    {
        session(['locale' => 'es']);

        return $this->moved($request, route('privacy', absolute: false));
    }

    private function moved(Request $request, string $path): RedirectResponse
    {
        $path = rtrim($path, '/') ?: '/';
        $query = $request->getQueryString();

        return redirect($path.($query ? "?{$query}" : ''), 301);
    }
}
