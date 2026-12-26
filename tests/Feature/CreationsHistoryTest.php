<?php

namespace Tests\Feature;

use App\Support\Demo\DemoCreations;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Phase 2 My creations + History: page shells, the shared workspace config
 * (seeds, enums, labels), Results save hooks and the design template bank.
 * Store behaviour is covered by tests/Browser/creations-check.cjs.
 */
class CreationsHistoryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function pageJson(string $uri, string $id): array
    {
        $html = $this->get($uri)->assertOk()->getContent();
        $this->assertSame(1, preg_match('#<script type="application/json" id="'.$id.'">(.*?)</script>#s', $html, $m), "No #$id on $uri");

        return json_decode($m[1], true, flags: JSON_THROW_ON_ERROR);
    }

    public static function pages(): array
    {
        return ['creations' => ['/app/creations'], 'creation' => ['/app/creations/ex-1'], 'history' => ['/app/history']];
    }

    #[DataProvider('pages')]
    public function test_pages_render_in_every_locale_with_demo_labels(string $uri): void
    {
        foreach (['ar' => 'rtl', 'fr' => 'ltr', 'en' => 'ltr'] as $locale => $dir) {
            app()->setLocale($locale);
            $this->get("$uri?lang=$locale")->assertOk()
                ->assertSee('<html lang="'.$locale.'" dir="'.$dir.'">', false)
                ->assertSee('id="cf-workspace-config"', false)
                ->assertSee(__('creations.demo_title'));
        }
    }

    public function test_creations_page_has_filters_empty_states_dialogs_and_design_bank(): void
    {
        $html = $this->get('/app/creations?lang=fr')->assertOk()->getContent();
        foreach (['data-filter="q"', 'data-filter="status"', 'data-filter="category"', 'data-filter="format"', 'data-filter="sort"',
            'data-empty="none"', 'data-empty="results"', 'id="cf-creation-delete"', 'id="cf-creation-replace"', 'id="cf-creation-preview"'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
        foreach (DemoCreations::LAYOUTS as $layout) {
            $this->assertStringContainsString('data-design-template="'.$layout.'"', $html, "Missing template for $layout");
        }
    }

    public function test_history_page_has_type_and_date_filters_and_empty_state(): void
    {
        app()->setLocale('fr');
        $html = $this->get('/app/history?lang=fr')->assertOk()->getContent();
        $this->assertStringContainsString('data-filter="type"', $html);
        $this->assertStringContainsString('data-filter="date"', $html);
        foreach (['products', 'briefs', 'creations'] as $group) {
            $this->assertStringContainsString('value="group:'.$group.'"', $html);
        }
        foreach (array_keys(__('history.types')) as $type) {
            $this->assertStringContainsString('value="'.$type.'"', $html);
        }
        $this->assertStringContainsString('data-empty="none"', $html);
        $this->assertStringContainsString('id="cf-history-clear"', $html);
    }

    public function test_workspace_config_seeds_are_valid_snapshots(): void
    {
        $cfg = $this->pageJson('/app/creations?lang=fr', 'cf-workspace-config');
        $seeds = $cfg['creationStore']['seeds'];
        $this->assertCount(6, $seeds);
        $this->assertCount(6, array_unique(array_column($seeds, 'id')));
        $this->assertEqualsCanonicalizing(['draft', 'selected', 'finalized'], array_values(array_unique(array_column($seeds, 'status'))));
        $this->assertEqualsCanonicalizing(['portrait', 'square', 'story'], array_values(array_unique(array_column(array_column($seeds, 'design'), 'format'))));

        $productIds = array_column($cfg['productStore']['seeds'], 'id');
        foreach ($seeds as $c) {
            $this->assertTrue($c['seed']);
            $this->assertContains($c['design']['layout'], $cfg['enums']['layouts']);
            $this->assertContains($c['design']['direction'], $cfg['enums']['styles']);
            $this->assertContains($c['brief']['objective'], $cfg['enums']['objectives']);
            $this->assertContains($c['brief']['category'], $cfg['enums']['categories']);
            foreach (['primary', 'accent', 'bg', 'ink'] as $k) {
                $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/i', $c['design']['palette'][$k]);
            }
            $this->assertFileExists(public_path(ltrim(parse_url($c['design']['image'], PHP_URL_PATH), '/')));
            $this->assertContains($c['product_ref']['id'], $productIds, 'Example creations link to seed products');
            $this->assertNotSame('', $c['caption']);
        }
    }

    public function test_workspace_config_has_store_metadata_and_labels(): void
    {
        $cfg = $this->pageJson('/app?lang=en', 'cf-workspace-config');
        $this->assertSame('cf.products.v2', $cfg['productStore']['key']);
        $this->assertSame('cf.creations.v1', $cfg['creationStore']['key']);
        $this->assertSame('cf.activity.v1', $cfg['activityStore']['key']);
        $this->assertSame(200, $cfg['activityStore']['max']);
        $this->assertSame(['draft', 'selected', 'finalized'], $cfg['enums']['statuses']);
        $this->assertCount(14, $cfg['labels']['activity']);
        $this->assertStringNotContainsString(config('app.key'), json_encode($cfg));
    }

    public function test_product_seeds_carry_localised_sample_text(): void
    {
        $seed = collect($this->pageJson('/app?lang=fr', 'cf-workspace-config')['productStore']['seeds'])->firstWhere('id', '1');
        $this->assertTrue($seed['seed']);
        $this->assertSame(['ar' => 'عطر العود الملكي', 'fr' => 'Oud Royal', 'en' => 'Royal Oud'], $seed['i18n']['name']);
        $this->assertArrayHasKey('description', $seed['i18n']);
    }

    public function test_results_page_offers_saving_with_snapshot_records_and_demo_labels(): void
    {
        app()->setLocale('fr');
        $html = $this->get('/app/results?lang=fr&demo=cafe&format=square')->assertOk()->getContent();
        $this->assertStringContainsString('data-action="save-creation"', $html);
        $this->assertStringContainsString('data-action="save-new"', $html);
        $this->assertStringContainsString('data-saved-link', $html);
        $this->assertStringContainsString(__('creations.save.demo'), $html);
        // The old misleading "saved automatically" claim is gone.
        $this->assertStringNotContainsString('Enregistré automatiquement', $html);

        $records = $this->pageJson('/app/results?lang=fr&demo=cafe&format=square', 'cf-results-records');
        $this->assertCount(3, $records);
        $this->assertCount(3, array_unique(array_column(array_column($records, 'design'), 'layout')));
        foreach ($records as $i => $r) {
            $this->assertSame($i, $r['proposal']);
            $this->assertSame('square', $r['design']['format']);
            $this->assertSame('restaurant', $r['brief']['category']);
        }
    }

    public function test_dashboard_uses_store_driven_lists(): void
    {
        $this->get('/app?lang=fr')->assertOk()
            ->assertSee('data-dash-products', false)
            ->assertSee('data-dash-products-empty', false)
            ->assertSee('data-dash-creations', false)
            ->assertSee('data-design-template="split"', false)
            ->assertDontSee('cf-quick-product" href', false);
    }

    public function test_malformed_creation_ids_return_404_and_unknown_ids_render_not_found(): void
    {
        $this->get('/app/creations/bad%20id')->assertNotFound();
        $this->get('/app/creations/'.str_repeat('x', 41))->assertNotFound();
        $this->get('/app/creations/c-unknown?lang=fr')->assertOk()
            ->assertSee('data-not-found', false)
            ->assertSee('data-creation-id="c-unknown"', false);
    }

    public function test_sidebar_links_to_creations_and_history(): void
    {
        $this->get('/app?lang=fr')->assertOk()
            ->assertSee('href="'.route('app.creations').'"', false)
            ->assertSee('href="'.route('app.history').'"', false);
    }
}
