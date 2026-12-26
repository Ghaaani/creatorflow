<?php

namespace App\Support\Demo;

/**
 * Phase 2: business profile configuration for the demo browser store.
 *
 * No profile exists until the user creates one. The fictional example
 * profile below is loaded only on explicit request and is always flagged
 * `demo: true` (shown as "Example" in the interface). Nothing about the
 * user's business is sent to or stored on the server in Phase 2.
 */
class DemoBusiness
{
    public const TONES = ['auto', 'professional', 'elegant', 'friendly', 'energetic', 'luxury'];

    public const AD_CONTACTS = ['none', 'phone', 'whatsapp', 'instagram', 'website'];

    /** Fictional example profile (same fictional business as the demo data). */
    public static function demoProfile(): array
    {
        $biz = DemoData::businesses()[DemoData::ACCOUNT_BUSINESS];

        return [
            'name' => cf_t(['ar' => $biz['name']['ar'], 'fr' => $biz['name']['latin'], 'en' => $biz['name']['latin']]),
            'category' => $biz['category'],
            'tagline' => cf_t(['ar' => 'عطور شرقية ومنتجات طبيعية', 'fr' => 'Parfums orientaux et soins naturels', 'en' => 'Oriental fragrances and natural care']),
            'description' => cf_t($biz['description']),
            'brand' => ['mode' => 'custom', 'primary' => $biz['palette']['primary'], 'secondary' => $biz['palette']['bg'], 'accent' => $biz['palette']['accent']],
            'contact' => ['phone' => $biz['phone'], 'whatsapp' => '+212 0 00 00 00 00', 'email' => 'contact@example.org', 'website' => 'https://www.example.ma/'],
            'city' => cf_t($biz['city']),
            'address' => '',
            'social' => ['instagram' => ltrim($biz['instagram'], '@'), 'facebook' => '', 'tiktok' => '', 'other' => ''],
            'language' => 'ary',
            'tone' => 'elegant',
            'ad_contact' => 'instagram',
            'audience' => '',
            'instructions' => '',
        ];
    }

    /** Brand colour presets per category (the automatic branding). */
    public static function presets(): array
    {
        $out = [];
        foreach (WizardConfig::CATEGORY_SETS as $category => $set) {
            $p = DemoData::businesses()[$set]['palette'];
            $out[$category] = ['primary' => $p['primary'], 'secondary' => $p['bg'], 'accent' => $p['accent']];
        }

        return $out;
    }

    public static function storeConfig(): array
    {
        return [
            'key' => 'cf.business.v1',
            'seedVersion' => 1,
            'demo' => self::demoProfile(),
            'presets' => self::presets(),
        ];
    }
}
