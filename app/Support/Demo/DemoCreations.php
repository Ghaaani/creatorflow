<?php

namespace App\Support\Demo;

use App\Http\Requests\CreatePostDraftRequest;

/**
 * Phase 2: example creations and the workspace configuration shared by the
 * demo browser stores (products, creations, activity history).
 *
 * Creation record (browser now, `creations` table in Phase 3):
 *   id            string   examples "ex-1".., user "c-…"
 *   seed          bool     true for examples
 *   title         string   product name at save time
 *   status        string   draft | selected | finalized (demo statuses)
 *   product_ref   ?{id, name}  link to the product it came from (may later disappear)
 *   brief         object   snapshot of the advertising brief (category, product fields, prefs)
 *   design        object   snapshot used to re-render the exact design (DesignPost::snapshot)
 *   caption       string   post text; hashtags string[]
 *   proposal      int      0..2 — which of the three proposals was chosen
 *   source        string   example | wizard
 *   created_at / updated_at  ISO-8601
 */
class DemoCreations
{
    public const STATUSES = ['draft', 'selected', 'finalized'];

    public const LAYOUTS = ['hero_center', 'split', 'full_bleed', 'framed_editorial', 'floating_card', 'minimal'];

    /** Old demo objective keys → wizard objectives. */
    private const OBJECTIVES = ['introduce' => 'launch', 'sales' => 'promotion', 'customers' => 'awareness', 'discount' => 'promotion', 'engagement' => 'engagement', 'awareness' => 'awareness'];

    private const SET_CATEGORY = ['perfume' => 'perfume', 'fashion' => 'fashion', 'cafe' => 'restaurant', 'realestate' => 'realestate', 'services' => 'services', 'education' => 'education', 'tech' => 'electronics'];

    private const SET_PRODUCT = ['perfume' => '1', 'fashion' => '6', 'cafe' => '7', 'realestate' => '8', 'services' => '9', 'education' => '10', 'tech' => '11'];

    public static function seeds(): array
    {
        // [id, set, proposal, format, status, hours ago]
        $rows = [
            ['ex-1', 'perfume', 0, 'portrait', 'finalized', 20],
            ['ex-2', 'cafe', 2, 'square', 'selected', 44],
            ['ex-3', 'tech', 0, 'portrait', 'selected', 70],
            ['ex-4', 'fashion', 1, 'story', 'draft', 96],
            ['ex-5', 'realestate', 0, 'square', 'finalized', 130],
            ['ex-6', 'perfume', 2, 'portrait', 'draft', 160],
        ];
        $sets = DemoData::proposalSets();

        return array_map(function ($r) {
            [$id, $set, $index, $format, $status, $hours] = $r;
            $at = now()->subHours($hours);

            return ['id' => $id, 'seed' => true, 'status' => $status] + self::fromSet($set, $index, $format) + [
                'created_at' => $at->copy()->subHours(2)->toIso8601String(),
                'updated_at' => $at->toIso8601String(),
            ];
        }, $rows);
    }

    /** Creation content (brief + design snapshot) for one demo proposal. */
    public static function fromSet(string $set, int $index, string $format): array
    {
        $sets = DemoData::proposalSets();
        $project = $sets[$set]['project'];
        $post = DesignPost::make($set, $index);
        $arabic = in_array($project['lang'], ['ar', 'ary'], true);
        $name = $project['product'][$arabic ? 'ar' : ($project['lang'] === 'en' ? 'en' : 'fr')];

        return [
            'title' => $name,
            'product_ref' => ['id' => self::SET_PRODUCT[$set], 'name' => $name],
            'brief' => [
                'category' => self::SET_CATEGORY[$set],
                'language' => $project['lang'],
                'objective' => self::OBJECTIVES[$project['objective']] ?? 'launch',
                'format' => $format,
                'style' => 'auto',
                'instructions' => '',
                'product' => [
                    'name' => $name, 'description' => $post['sub'] ?? '', 'price' => (string) $sets[$set]['price'],
                    'promo_price' => '', 'currency' => 'MAD', 'offer' => '', 'cta' => '',
                ],
            ],
            'design' => DesignPost::snapshot($post, $format),
            'caption' => $post['caption'],
            'hashtags' => $post['hashtags'],
            'proposal' => $index,
            'source' => 'example',
        ];
    }

    /** The three proposals shown on the (non-wizard) Results page, ready to save. */
    public static function resultRecords(string $set, string $format): array
    {
        return array_map(fn ($i) => self::fromSet($set, $i, $format), [0, 1, 2]);
    }

    /** One rendered post per layout family, used as client-side templates. */
    public static function templatePosts(): array
    {
        $out = [];
        foreach (DemoData::setKeys() as $set) {
            foreach (DesignPost::set($set) as $post) {
                $out[$post['layout']] ??= $post;
            }
        }

        return array_intersect_key($out, array_flip(self::LAYOUTS));
    }

    /** Configuration embedded in every workspace page (no secrets, demo data only). */
    public static function workspaceConfig(): array
    {
        $products = DemoProducts::config();

        return [
            'locale' => app()->getLocale(),
            'productStore' => [
                'key' => $products['storeKey'],
                'seedVersion' => $products['seedVersion'],
                'seeds' => $products['seeds'],
                'currency' => $products['i18n']['currency'],
            ],
            'creationStore' => [
                'key' => 'cf.creations.v1',
                'seedVersion' => 1,
                'seeds' => self::seeds(),
                'max' => 40,
            ],
            'activityStore' => ['key' => 'cf.activity.v1', 'seedVersion' => 1, 'max' => 200],
            'businessStore' => DemoBusiness::storeConfig(),
            'accountStore' => DemoAccount::storeConfig(),
            'enums' => [
                'categories' => CreatePostDraftRequest::CATEGORIES,
                'languages' => array_keys(config('creatorflow.content_languages')),
                'objectives' => DemoCopy::OBJECTIVES,
                'formats' => array_keys(config('creatorflow.formats')),
                'styles' => CreatePostDraftRequest::STYLES,
                'layouts' => self::LAYOUTS,
                'statuses' => self::STATUSES,
            ],
            'urls' => [
                'creations' => route('app.creations'),
                'creation' => route('app.creations.show', ['creation' => '__ID__']),
                'product' => route('app.products.show', ['product' => '__ID__']),
                'wizard' => route('app.create'),
                'history' => route('app.history'),
                'business' => route('app.business'),
                'businessValidate' => route('app.business.validate'),
                'products' => route('app.products'),
                'settings' => route('app.settings'),
                'settingsValidate' => route('app.settings.validate'),
            ],
            'labels' => [
                'categories' => collect(CreatePostDraftRequest::CATEGORIES)->mapWithKeys(fn ($c) => [$c => __("options.categories.$c")]),
                'languages' => __('options.languages'),
                'objectives' => collect(__('wizard.step3.objectives'))->map(fn ($o) => $o['t']),
                'formats' => __('options.formats'),
                'styles' => ['auto' => __('wizard.step3.styles.auto')] + __('designs.directions'),
                'layouts' => __('designs.layouts'),
                'statuses' => __('creations.statuses'),
                'activity' => __('history.types'),
                'savedToast' => __('creations.toasts.saved'),
                'updatedToast' => __('creations.toasts.updated'),
                'storageFull' => __('creations.errors.storage'),
                'copySuffix' => __('products.copy_suffix'),
                'save' => __('creations.save'),
                'business' => __('business.shared'),
                'tones' => __('business.tones'),
                'creationToasts' => __('creations.toasts'),
            ],
        ];
    }
}
