<?php

if (! function_exists('cf_t')) {
    /**
     * Pick the current-locale value from a per-locale array
     * (e.g. demo data ['ar' => ..., 'fr' => ...]); falls back to fr, then first.
     */
    function cf_t(array|string|null $value, ?string $locale = null): string
    {
        if (! is_array($value)) {
            return (string) $value;
        }
        $locale ??= app()->getLocale();

        return $value[$locale] ?? $value['latin'] ?? $value['fr'] ?? (string) reset($value);
    }
}

if (! function_exists('cf_dir')) {
    /** Text direction of the current UI locale. */
    function cf_dir(): string
    {
        return config('creatorflow.ui_locales.'.app()->getLocale().'.dir', 'rtl');
    }
}
