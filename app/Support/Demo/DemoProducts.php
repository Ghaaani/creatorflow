<?php

namespace App\Support\Demo;

use App\Http\Requests\StoreProductRequest;

/**
 * Phase 2: seed products and browser configuration for My Products and the
 * creation wizard (one data model, one source).
 *
 * The seeds are handed to a demo-only, session-scoped browser store
 * (resources/js/product-store.js). Nothing is persisted on the server.
 * Phase 3 replaces this with Eloquent `Product` / `ProductImage` models and
 * the same field names.
 *
 * Product model (browser and future database):
 *   id          string   seeds use "1".."11"; demo-created products "d-xxxx"
 *   seed        bool     true for sample products (may carry localised `i18n` text)
 *   i18n        ?object  {name|description|offer: {ar, fr, en}} for samples; the stored
 *                        name/description/offer is null until the user edits that field
 *   name        string   required, 2–60 chars
 *   description string   ≤ 160 chars
 *   category    string   one of StoreProductRequest::CATEGORIES
 *   price       ?float   > 0
 *   promo_price ?float   > 0 and < price
 *   currency    string   MAD | EUR | USD
 *   offer       string   ≤ 40 chars (promotional message)
 *   cta         string   ≤ 30 chars (call to action)
 *   status      string   active | draft | archived
 *   photos      array    ≤ 4 × {id, src, name}; src = same-origin URL or data:image/jpeg
 *   primary     ?string  id of the main photo
 *   created_at / updated_at  ISO-8601 strings
 */
class DemoProducts
{
    /** Seed products, names/descriptions resolved in the current UI locale. */
    public static function seeds(): array
    {
        $now = now();
        $rows = [];
        foreach (DemoData::products() as $p) {
            $rows[] = [
                'id' => (string) $p['id'],
                'name' => $p['name'],
                'description' => $p['description'],
                'category' => 'perfume',
                'price' => $p['price'],
                'gallery' => $p['gallery'],
            ];
        }
        // Statuses / promos for the account's perfume products
        $rows[0] += ['status' => 'active'];
        $rows[1] += ['status' => 'active', 'offer' => ['ar' => 'هدية مثالية لعيد الأم', 'fr' => 'Idéal pour la fête des mères', 'en' => 'Perfect for Mother’s Day']];
        $rows[2] += ['status' => 'active', 'promo_price' => 240];
        $rows[3] += ['status' => 'draft'];
        $rows[4] += ['status' => 'archived'];

        // One product for each other category, from the existing demo sets
        $extra = [
            ['6', 'fashion', 'fashion', 590, null, 'active', ['fashion-bag-camel.jpg', 'fashion-bag-red.jpg'], [
                'ar' => 'حقيبة جلدية بلون الكاميل، بحزام قابل للتعديل.', 'fr' => 'Sac en cuir couleur camel, bandoulière réglable.', 'en' => 'Camel-coloured leather bag with an adjustable strap.']],
            ['7', 'restaurant', 'cafe', 70, null, 'active', ['food-tagine.jpg'], [
                'ar' => 'كسكس بسبع خضاري، يُحضَّر كل يوم جمعة.', 'fr' => 'Couscous aux sept légumes, préparé chaque vendredi.', 'en' => 'Seven-vegetable couscous, made every Friday.']],
            ['8', 'realestate', 'realestate', 3200000, null, 'active', ['realestate-villa.jpg', 'realestate-living.jpg'], [
                'ar' => 'فيلا بمسبح في مالاباطا، 4 غرف، 320 م².', 'fr' => 'Villa avec piscine à Malabata, 4 chambres, 320 m².', 'en' => 'Villa with pool in Malabata, 4 bedrooms, 320 m².']],
            ['9', 'services', 'services', 2500, null, 'active', ['services-office.jpg'], [
                'ar' => 'الأنظمة الأساسية، التسجيل والإجراءات الإدارية.', 'fr' => 'Statuts, immatriculation et démarches administratives.', 'en' => 'Articles, registration and paperwork.']],
            ['10', 'education', 'education', 600, null, 'draft', ['education-students.jpg'], [
                'ar' => 'حصص مسائية في مجموعات صغيرة.', 'fr' => 'Cours du soir en petits groupes.', 'en' => 'Evening classes in small groups.']],
            ['11', 'electronics', 'tech', 349, 299, 'active', ['tech-headphones.jpg', 'tech-smartwatch.jpg'], [
                'ar' => 'كاسك بلوتوث مريح للعمل والسفر.', 'fr' => 'Casque Bluetooth confortable pour le travail et les voyages.', 'en' => 'Comfortable Bluetooth headphones for work and travel.']],
        ];
        $sets = DemoData::proposalSets();
        foreach ($extra as [$id, $category, $set, $price, $promo, $status, $gallery, $desc]) {
            $rows[] = [
                'id' => $id, 'name' => $sets[$set]['project']['product'], 'description' => $desc,
                'category' => $category, 'price' => $price, 'promo_price' => $promo, 'status' => $status, 'gallery' => $gallery,
            ];
        }

        return array_map(function ($r) use ($now) {
            $photos = array_values(array_map(fn ($file, $i) => [
                'id' => "s{$r['id']}-".($i + 1),
                'src' => asset('demo/'.$file),
                'name' => $file,
            ], $r['gallery'], array_keys($r['gallery'])));
            // Staggered dates so "recently updated" sorting is meaningful
            $updated = $now->copy()->subHours((int) $r['id'] * 7);

            // Localised sample text is kept for every locale so the browser store can
            // display it in the current interface language (until the user edits it).
            $loc = fn ($v) => is_array($v) ? array_intersect_key($v + ['ar' => '', 'fr' => '', 'en' => ''], ['ar' => 1, 'fr' => 1, 'en' => 1]) : null;

            return [
                'id' => $r['id'],
                'seed' => true,
                'i18n' => array_filter([
                    'name' => $loc($r['name']),
                    'description' => $loc($r['description']),
                    'offer' => isset($r['offer']) ? $loc($r['offer']) : null,
                ]),
                'name' => cf_t($r['name']),
                'description' => cf_t($r['description']),
                'category' => $r['category'],
                'price' => $r['price'],
                'promo_price' => $r['promo_price'] ?? null,
                'currency' => 'MAD',
                'offer' => isset($r['offer']) ? cf_t($r['offer']) : '',
                'cta' => '',
                'status' => $r['status'],
                'photos' => $photos,
                'primary' => $photos[0]['id'] ?? null,
                'created_at' => $updated->copy()->subDays(10)->toIso8601String(),
                'updated_at' => $updated->toIso8601String(),
            ];
        }, $rows);
    }

    /** Browser configuration for the product pages and the wizard. */
    public static function config(): array
    {
        $accountCategory = DemoData::businesses()[DemoData::ACCOUNT_BUSINESS]['category'];

        return [
            'storeKey' => 'cf.products.v2',
            // v2: sample products keep localised text (i18n) instead of a frozen copy.
            // Bump when seed data changes so old session data is replaced.
            'seedVersion' => 2,
            'seeds' => self::seeds(),
            'accountCategory' => $accountCategory,
            'categories' => collect(WizardConfig::CATEGORY_SETS)->keys()->mapWithKeys(fn ($c) => [$c => [
                'label' => __("options.categories.$c"),
                'icon' => WizardConfig::CATEGORY_ICONS[$c],
            ]])->all(),
            'statuses' => StoreProductRequest::STATUSES,
            'limits' => [
                'photos' => 4, 'photoBytes' => 10 * 1024 * 1024, 'photoEdge' => 1280,
                'name' => 60, 'description' => 160, 'offer' => 40, 'cta' => 30,
                'maxPrice' => StoreProductRequest::MAX_PRICE, 'pageSize' => 12,
            ],
            'urls' => [
                'index' => route('app.products'),
                'create' => route('app.products.create'),
                'show' => route('app.products.show', ['product' => '__ID__']),
                'edit' => route('app.products.edit', ['product' => '__ID__']),
                'wizard' => route('app.create', ['product' => '__ID__']),
                'validate' => route('app.products.validate'),
            ],
            'i18n' => [
                'statuses' => __('products.statuses'),
                'currency' => ['MAD' => __('common.currency'), 'EUR' => '€', 'USD' => '$'],
                'actions' => __('products.actions'),
                'errors' => array_merge(__('wizard.errors'), __('products.errors')),
                'toasts' => __('products.toasts'),
                'count' => __('products.count'),
                'copySuffix' => __('products.copy_suffix'),
                'updated' => __('products.updated'),
                'noPrice' => __('products.no_price'),
                'none' => __('wizard.step4.none'),
                'charsLeft' => __('wizard.step2.chars_left'),
                'primary' => __('wizard.step2.primary'),
                'makePrimary' => __('wizard.step2.make_primary'),
                'removePhoto' => __('wizard.step2.remove_photo'),
                'moveEarlier' => __('products.form.move_earlier'),
                'moveLater' => __('products.form.move_later'),
                'photoCount' => __('products.photo_count'),
            ],
        ];
    }
}
