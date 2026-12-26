<?php

namespace App\Support\Demo;

/**
 * Builds the view-model a design template needs (Phase 2: from demo data).
 * In Phase 5 the same shape is produced from GeneratedPost + BusinessProfile.
 */
class DesignPost
{
    public static function make(string $setKey, int $index, array $override = []): array
    {
        $set = DemoData::proposalSets()[$setKey];
        $biz = DemoData::businesses()[$setKey];
        $p = $set['proposals'][$index];
        $lang = $set['project']['lang'];
        $langCfg = config('creatorflow.content_languages.'.$lang);
        $isArabic = $langCfg['script'] === 'arab';

        $price = $override['price'] ?? $set['price'];

        return array_merge([
            'set' => $setKey,
            'index' => $index,
            'letter' => chr(65 + $index),
            'layout' => $p['layout'],
            'direction' => $p['direction'],
            'lang' => $lang,
            'html_lang' => $langCfg['html_lang'],
            'dir' => $langCfg['dir'],
            'image' => asset('demo/'.($override['image'] ?? $set['image'])),
            'palette' => $biz['palette'],
            'business' => $isArabic ? $biz['name']['ar'] : $biz['name']['latin'],
            'initials' => $isArabic ? $biz['initials']['ar'] : $biz['initials']['latin'],
            'contact' => $biz['phone'].'  ·  '.$biz['instagram'],
            'product' => $set['project']['product'][$isArabic ? 'ar' : ($lang === 'en' ? 'en' : 'fr')] ?? '',
            'headline' => $p['headline'],
            'sub' => $p['sub'] ?? null,
            'cta' => $p['cta'],
            'tag' => $p['tag'] ?? null,
            'kicker' => $p['kicker'] ?? null,
            'caption' => $p['caption'],
            'hashtags' => $p['hashtags'],
            'price_amount' => self::number($price, $lang),
            'price_currency' => self::currency($lang),
            'price_prefix' => $set['price_prefix'][$isArabic ? 'ar' : 'fr'] ?? null,
            'price_suffix' => $set['price_suffix'][$isArabic ? 'ar' : 'fr'] ?? null,
        ], $override['fields'] ?? []);
    }

    /** All three proposals of a set. */
    public static function set(string $setKey): array
    {
        return array_map(fn ($i) => self::make($setKey, $i), [0, 1, 2]);
    }

    public static function number(int|float $amount, string $lang): string
    {
        // Thin no-break space as thousands separator (works in RTL and LTR)
        return number_format($amount, 0, ',', "\u{202F}");
    }

    public static function currency(string $lang): string
    {
        return match ($lang) {
            'ar', 'ary' => 'درهم',
            'en' => 'MAD',
            default => 'DH',
        };
    }

    /**
     * Design snapshot: exactly what resources/js/demo-preview.js hydrateDesign()
     * needs to re-render this proposal. Saved creations store this object, so
     * reopening one shows the same design whatever happens to products later.
     */
    public static function snapshot(array $post, string $format = 'portrait'): array
    {
        $currency = $post['price_currency'].($post['price_suffix'] ? ' '.$post['price_suffix'] : '');

        return [
            'layout' => $post['layout'],
            'direction' => $post['direction'],
            'format' => $format,
            'lang' => $post['lang'],
            'htmlLang' => $post['html_lang'],
            'dir' => $post['dir'],
            'palette' => $post['palette'],
            'business' => $post['business'],
            'initials' => $post['initials'],
            'contact' => $post['contact'],
            'product' => $post['product'],
            'headline' => strip_tags($post['headline'], '<b>'),
            'sub' => $post['sub'] ?? '',
            'tag' => $post['tag'] ?? '',
            'kicker' => $post['kicker'] ?? '',
            'cta' => $post['cta'],
            'pricePrefix' => $post['price_prefix'] ?? '',
            'priceAmount' => $post['price_amount'],
            'priceOld' => '',
            'priceCurrency' => $currency,
            'image' => $post['image'],
            'isDemoImage' => false,
        ];
    }

    /** Plain text used for the "Edit text" form. */
    public static function editable(array $post): array
    {
        return [
            'headline' => strip_tags($post['headline']),
            'sub' => $post['sub'],
            'cta' => $post['cta'],
            'caption' => $post['caption'],
            'hashtags' => implode(' ', $post['hashtags']),
            'dir' => $post['dir'],
        ];
    }
}
