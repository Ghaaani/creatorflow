<?php

namespace App\Support\Demo;

/**
 * Phase 2 demo account settings. The demo user (Salma Benali) is fictional;
 * personalised settings live only in the browser tab (`cf.account.v1`).
 * Passwords and credentials are never part of this store.
 */
class DemoAccount
{
    public const TEXT_SIZES = ['normal', 'large'];

    public const DENSITIES = ['comfortable', 'compact'];

    public const MOTIONS = ['system', 'reduce'];

    /** Avatar colours: all keep white initials at ≥ 4.5:1 contrast. */
    public const AVATAR_COLORS = ['#102A43', '#1769AA', '#0E6B5C', '#6B3A75', '#A2462A', '#4A5568'];

    public static function defaults(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $user = DemoData::user();

        return [
            'display_name' => $locale === 'ar' ? $user['name'] : $user['name_latin'],
            'role' => __('settings.account.role_default', [], $locale),
            'avatar_color' => self::AVATAR_COLORS[0],
            'prefs' => ['text_size' => 'normal', 'density' => 'comfortable', 'motion' => 'system'],
        ];
    }

    public static function storeConfig(): array
    {
        return [
            'key' => 'cf.account.v1',
            'seedVersion' => 1,
            'defaults' => self::defaults(),
            'colors' => self::AVATAR_COLORS,
            'textSizes' => self::TEXT_SIZES,
            'densities' => self::DENSITIES,
            'motions' => self::MOTIONS,
        ];
    }
}
