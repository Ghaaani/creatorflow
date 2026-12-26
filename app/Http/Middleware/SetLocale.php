<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the interface (UI) locale.
 *
 * Order: ?lang= query (persisted) → session → user preference (Phase 3)
 * → Accept-Language → configured default (Arabic).
 *
 * The UI locale is independent from the language of generated content.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = array_keys(config('creatorflow.ui_locales'));

        $locale = $request->query('lang');
        if ($locale && in_array($locale, $supported, true)) {
            $request->session()->put('locale', $locale);
        } else {
            $locale = $request->session()->get('locale')
                ?? $request->getPreferredLanguage($supported)
                ?? config('app.locale');
        }

        if (! in_array($locale, $supported, true)) {
            $locale = config('app.locale');
        }

        App::setLocale($locale);

        return $next($request);
    }
}
