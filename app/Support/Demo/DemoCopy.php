<?php

namespace App\Support\Demo;

/**
 * Phase 2 only: fixed snippets in each *content* language, used by the
 * wizard's demo preview to fill templates with the user's own data.
 *
 * This is NOT generated marketing copy. The preview only re-uses what the
 * user typed (product name, description, price, offer) plus these neutral
 * defaults; real copywriting arrives with the AI layer in Phase 4.
 */
class DemoCopy
{
    public const OBJECTIVES = ['promotion', 'launch', 'awareness', 'announcement', 'engagement'];

    public static function all(): array
    {
        return [
            'ar' => [
                'cta' => ['promotion' => 'اطلب الآن', 'launch' => 'اكتشف الجديد', 'awareness' => 'تعرّف علينا', 'announcement' => 'اعرف المزيد', 'engagement' => 'شاركنا رأيك'],
                'tag' => ['promotion' => 'عرض خاص', 'launch' => 'جديد', 'awareness' => 'تعرّف علينا', 'announcement' => 'إعلان', 'engagement' => 'شاركنا'],
                'price_line' => 'السعر: :price',
                'instead_of' => 'بدلاً من :price',
            ],
            'ary' => [
                'cta' => ['promotion' => 'طلب دابا', 'launch' => 'اكتاشف الجديد', 'awareness' => 'تعرفو علينا', 'announcement' => 'عرف كثر', 'engagement' => 'قولو لينا رأيكم'],
                'tag' => ['promotion' => 'عرض خاص', 'launch' => 'جديد', 'awareness' => 'تعرفو علينا', 'announcement' => 'إعلان', 'engagement' => 'شاركونا'],
                'price_line' => 'الثمن: :price',
                'instead_of' => 'عوض :price',
            ],
            'fr' => [
                'cta' => ['promotion' => 'Commander', 'launch' => 'Découvrir', 'awareness' => 'Nous découvrir', 'announcement' => 'En savoir plus', 'engagement' => 'Donnez votre avis'],
                'tag' => ['promotion' => 'Offre spéciale', 'launch' => 'Nouveau', 'awareness' => 'À découvrir', 'announcement' => 'Annonce', 'engagement' => 'À vous !'],
                'price_line' => 'Prix : :price',
                'instead_of' => 'au lieu de :price',
            ],
            'en' => [
                'cta' => ['promotion' => 'Order now', 'launch' => 'Discover', 'awareness' => 'Meet us', 'announcement' => 'Learn more', 'engagement' => 'Tell us'],
                'tag' => ['promotion' => 'Special offer', 'launch' => 'New', 'awareness' => 'Discover', 'announcement' => 'News', 'engagement' => 'Your turn'],
                'price_line' => 'Price: :price',
                'instead_of' => 'instead of :price',
            ],
        ];
    }

    /** Currency label as shown inside a design, per content language. */
    public static function currencies(): array
    {
        return [
            'MAD' => ['ar' => 'درهم', 'ary' => 'درهم', 'fr' => 'DH', 'en' => 'MAD'],
            'EUR' => ['ar' => '€', 'ary' => '€', 'fr' => '€', 'en' => '€'],
            'USD' => ['ar' => '$', 'ary' => '$', 'fr' => '$', 'en' => '$'],
        ];
    }
}
