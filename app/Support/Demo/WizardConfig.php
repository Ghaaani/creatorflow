<?php

namespace App\Support\Demo;

use App\Http\Requests\CreatePostDraftRequest;
use Illuminate\Http\Request;

/**
 * Phase 2: configuration shared by the creation wizard and the Results
 * preview (categories, demo businesses, defaults, limits, labels).
 * Serialized to JSON for the browser; contains no secrets.
 */
class WizardConfig
{
    /** Wizard category key => demo proposal set key. */
    public const CATEGORY_SETS = [
        'perfume' => 'perfume',
        'fashion' => 'fashion',
        'restaurant' => 'cafe',
        'realestate' => 'realestate',
        'services' => 'services',
        'education' => 'education',
        'electronics' => 'tech',
    ];

    public const CATEGORY_ICONS = [
        'perfume' => 'bi-droplet', 'fashion' => 'bi-bag', 'restaurant' => 'bi-cup-hot', 'realestate' => 'bi-house',
        'services' => 'bi-briefcase', 'education' => 'bi-mortarboard', 'electronics' => 'bi-headphones',
    ];

    public static function build(Request $request): array
    {
        $locale = app()->getLocale();
        $businesses = DemoData::businesses();
        $sets = DemoData::proposalSets();
        $accountCategory = $businesses[DemoData::ACCOUNT_BUSINESS]['category'];

        $categories = [];
        foreach (self::CATEGORY_SETS as $category => $setKey) {
            $biz = $businesses[$setKey];
            $categories[$category] = [
                'set' => $setKey,
                'icon' => self::CATEGORY_ICONS[$category],
                'image' => asset('demo/'.$sets[$setKey]['image']),
                'business' => $biz['name'],
                'initials' => $biz['initials'],
                'city' => $biz['city'],
                'phone' => $biz['phone'],
                'instagram' => $biz['instagram'],
                'palette' => $biz['palette'],
                'layouts' => array_map(fn ($p) => ['layout' => $p['layout'], 'direction' => $p['direction']], $sets[$setKey]['proposals']),
            ];
        }

        // Same product source as My Products (demo browser store seeded from DemoProducts).
        $products = DemoProducts::config();
        $requested = (string) $request->query('product', '');
        $initialProduct = preg_match('/^[A-Za-z0-9_-]{1,40}$/', $requested) ? $requested : null;

        $config = [
            'accountCategory' => $accountCategory,
            'categories' => $categories,
            'productStore' => [
                'key' => $products['storeKey'],
                'seedVersion' => $products['seedVersion'],
                'seeds' => $products['seeds'],
                'currency' => $products['i18n']['currency'],
            ],
            'initial' => [
                'product' => $initialProduct,
                'step' => (int) $request->query('step') ?: null,
            ],
            'defaults' => [
                'language' => ['ar' => 'ar', 'fr' => 'fr', 'en' => 'en'][$locale] ?? 'ar',
                'objective' => 'launch',
                'format' => 'portrait',
                'style' => 'auto',
                'currency' => 'MAD',
            ],
            'limits' => [
                'photos' => 4, 'photoBytes' => 10 * 1024 * 1024, 'photoEdge' => 1280,
                'name' => 60, 'description' => 160, 'offer' => 40, 'cta' => 30, 'instructions' => 300,
                'maxPrice' => CreatePostDraftRequest::MAX_PRICE,
            ],
            'contentLanguages' => config('creatorflow.content_languages'),
            'copy' => DemoCopy::all(),
            'currencies' => DemoCopy::currencies(),
            'urls' => [
                'validate' => route('app.create.validate'),
                'results' => route('app.results'),
                'products' => route('app.products'),
            ],
            'i18n' => [
                'categories' => collect(self::CATEGORY_SETS)->keys()->mapWithKeys(fn ($c) => [$c => __("options.categories.$c")]),
                'languages' => __('options.languages'),
                'objectives' => collect(__('wizard.step3.objectives'))->map(fn ($o) => $o['t']),
                'formats' => __('options.formats'),
                'styles' => ['auto' => __('wizard.step3.styles.auto')] + __('designs.directions'),
                'errors' => __('wizard.errors'),
                'charsLeft' => __('wizard.step2.chars_left'),
                'stepOf' => __('wizard.step_of'),
                'steps' => array_values(__('wizard.steps')),
                'photosCount' => __('wizard.step4.photos_count'),
                'noPrice' => __('wizard.step4.no_price'),
                'none' => __('wizard.step4.none'),
                'demoPhoto' => __('wizard.step4.demo_photo'),
                'primary' => __('wizard.step2.primary'),
                'makePrimary' => __('wizard.step2.make_primary'),
                'removePhoto' => __('wizard.step2.remove_photo'),
                'restored' => __('wizard.draft.restored'),
                'exampleBusiness' => __('wizard.step1.example_business'),
                'captionNote' => __('wizard.results.caption_note'),
                'saved' => __('wizard.saved'),
                'editing' => __('creations.save.editing'),
                'preselected' => __('wizard.step1.preselected'),
                'business' => __('business.shared'),
                'tones' => __('business.tones'),
                'adContacts' => __('business.ad_contacts'),
                'review' => [
                    'category' => __('wizard.steps.business'),
                    'example' => __('wizard.review.example'),
                    'name' => __('wizard.step2.name'),
                    'description' => __('wizard.step2.description'),
                    'price' => __('wizard.step2.price'),
                    'offer' => __('wizard.step2.offer'),
                    'cta' => __('wizard.step2.cta'),
                    'photos' => __('wizard.step2.photos'),
                    'language' => __('wizard.step3.language'),
                    'objective' => __('wizard.step3.objective'),
                    'format' => __('wizard.step3.format'),
                    'style' => __('wizard.step3.style'),
                    'instructions' => __('wizard.step3.instructions'),
                    'tone' => __('business.shared.tone_label'),
                    'brand' => __('business.shared.branding_title'),
                ],
            ],
        ];

        return $config;
    }
}
