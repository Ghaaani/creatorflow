<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Phase 2 My Products: page shells, seed data (the single product source for
 * My Products and the wizard), route constraints and stateless validation.
 * Client-side behaviour (CRUD, search, wizard hand-off) is covered by
 * tests/Browser/products-check.cjs.
 */
class ProductsTest extends TestCase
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

    private function validProduct(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Savon noir', 'description' => 'Savon traditionnel, 250 g.', 'category' => 'perfume',
            'price' => '60', 'promo_price' => '49', 'currency' => 'MAD', 'offer' => '', 'cta' => '', 'status' => 'active', 'photo_count' => 2,
        ], $overrides);
    }

    public static function pages(): array
    {
        return [
            'list' => ['/app/products'],
            'add' => ['/app/products/create'],
            'details' => ['/app/products/1'],
            'edit' => ['/app/products/1/edit'],
        ];
    }

    #[DataProvider('pages')]
    public function test_product_pages_render_in_every_locale(string $uri): void
    {
        foreach (['ar' => 'rtl', 'fr' => 'ltr', 'en' => 'ltr'] as $locale => $dir) {
            app()->setLocale($locale);
            $this->get("$uri?lang=$locale")->assertOk()
                ->assertSee('<html lang="'.$locale.'" dir="'.$dir.'">', false)
                ->assertSee('id="cf-products-config"', false)
                ->assertSee(__('products.demo_title'));
        }
    }

    public function test_list_page_has_toolbar_empty_states_and_delete_confirmation(): void
    {
        app()->setLocale('fr');
        $this->get('/app/products?lang=fr')->assertOk()
            ->assertSee('data-products-index', false)
            ->assertSee('data-filter="q"', false)
            ->assertSee('data-filter="category"', false)
            ->assertSee('data-filter="status"', false)
            ->assertSee('data-filter="sort"', false)
            ->assertSee('data-view="grid"', false)
            ->assertSee('data-view="list"', false)
            ->assertSee('data-empty="none"', false)
            ->assertSee('data-empty="results"', false)
            ->assertSee('id="cf-delete-modal"', false)
            ->assertSee(__('products.add'))
            ->assertSee('href="'.route('app.products.create').'"', false);
    }

    public function test_form_has_all_fields_and_marks_the_name_as_required(): void
    {
        $html = $this->get('/app/products/create?lang=fr')->assertOk()->getContent();
        foreach (['name', 'description', 'category', 'price', 'promo_price', 'currency', 'offer', 'cta'] as $field) {
            $this->assertMatchesRegularExpression('/name="'.$field.'"/', $html, "Missing field $field");
        }
        foreach (['active', 'draft', 'archived'] as $status) {
            $this->assertStringContainsString('name="status" value="'.$status.'"', $html);
        }
        $this->assertStringContainsString('id="pf-photos" accept="image/jpeg,image/png,image/webp" multiple', $html);
        $this->assertMatchesRegularExpression('/id="pf-name" name="name" maxlength="60" required aria-required="true"/', $html);
        $this->assertStringContainsString('<meta name="csrf-token"', $html);
    }

    public function test_seed_products_cover_all_categories_and_statuses_with_valid_data(): void
    {
        $cfg = $this->pageJson('/app/products?lang=fr', 'cf-products-config');
        $seeds = $cfg['seeds'];

        $this->assertCount(11, $seeds);
        $this->assertCount(11, array_unique(array_column($seeds, 'id')));
        $this->assertEqualsCanonicalizing(array_keys($cfg['categories']), array_values(array_unique(array_column($seeds, 'category'))));
        $this->assertEqualsCanonicalizing(['active', 'draft', 'archived'], array_values(array_unique(array_column($seeds, 'status'))));

        foreach ($seeds as $p) {
            $this->assertNotSame('', $p['name']);
            $this->assertLessThanOrEqual(60, mb_strlen($p['name']));
            $this->assertLessThanOrEqual(160, mb_strlen($p['description']));
            $this->assertContains($p['currency'], ['MAD', 'EUR', 'USD']);
            if ($p['promo_price'] !== null) {
                $this->assertLessThan($p['price'], $p['promo_price'], "Promo must be lower for {$p['name']}");
            }
            $this->assertNotEmpty($p['photos']);
            $this->assertLessThanOrEqual(4, count($p['photos']));
            $this->assertContains($p['primary'], array_column($p['photos'], 'id'));
            foreach ($p['photos'] as $photo) {
                // No broken images: every seed photo is a local demo asset that exists.
                $path = parse_url($photo['src'], PHP_URL_PATH);
                $this->assertStringStartsWith('/demo/', $path);
                $this->assertFileExists(public_path(ltrim($path, '/')));
            }
        }
    }

    public function test_seed_names_follow_the_interface_language(): void
    {
        $fr = collect($this->pageJson('/app/products?lang=fr', 'cf-products-config')['seeds'])->firstWhere('id', '1');
        $ar = collect($this->pageJson('/app/products?lang=ar', 'cf-products-config')['seeds'])->firstWhere('id', '1');
        $this->assertSame('Oud Royal', $fr['name']);
        $this->assertSame('عطر العود الملكي', $ar['name']);
    }

    public function test_wizard_and_products_share_the_same_product_source(): void
    {
        $products = $this->pageJson('/app/products?lang=fr', 'cf-products-config');
        $wizard = $this->pageJson('/app/create?lang=fr', 'cf-wizard-config');

        $this->assertSame($products['storeKey'], $wizard['productStore']['key']);
        $this->assertSame($products['seedVersion'], $wizard['productStore']['seedVersion']);
        $this->assertSame(array_column($products['seeds'], 'id'), array_column($wizard['productStore']['seeds'], 'id'));
        $this->assertArrayNotHasKey('savedProducts', $wizard);
    }

    public function test_wizard_product_reference_is_format_checked(): void
    {
        $this->assertSame('d-abc123', $this->pageJson('/app/create?lang=fr&product=d-abc123', 'cf-wizard-config')['initial']['product']);
        $this->assertSame('5', $this->pageJson('/app/create?lang=fr&product=5', 'cf-wizard-config')['initial']['product']);
        $this->assertNull($this->pageJson('/app/create?lang=fr&product=%3Cscript%3E', 'cf-wizard-config')['initial']['product']);
        $this->assertNull($this->pageJson('/app/create?lang=fr', 'cf-wizard-config')['initial']['product']);
    }

    public function test_wizard_page_has_store_driven_shortcuts_and_product_notices(): void
    {
        $this->get('/app/create?lang=fr')->assertOk()
            ->assertSee('data-saved-strip', false)
            ->assertSee('data-product-notice', false)
            ->assertSee('data-prefilled-note', false);
    }

    public function test_malformed_product_ids_return_404(): void
    {
        $this->get('/app/products/bad%20id')->assertNotFound();
        $this->get('/app/products/'.str_repeat('a', 41))->assertNotFound();
        $this->get('/app/products/%3Cx%3E/edit')->assertNotFound();
    }

    public function test_unknown_but_well_formed_ids_render_a_not_found_state(): void
    {
        // Existence is decided by the browser store (demo); the shell must offer the state.
        foreach (['/app/products/d-unknown', '/app/products/d-unknown/edit'] as $uri) {
            $this->get("$uri?lang=fr")->assertOk()
                ->assertSee('data-not-found', false)
                ->assertSee('data-product-id="d-unknown"', false);
        }
    }

    public function test_sidebar_and_dashboard_link_to_products(): void
    {
        $this->get('/app?lang=fr')->assertOk()
            ->assertSee('href="'.route('app.products').'"', false)
            ->assertSee('href="'.route('app.products.create').'"', false);
    }

    // ---------- Stateless validation ----------

    public function test_a_valid_product_passes_validation(): void
    {
        $this->postJson('/app/products/validate', $this->validProduct())
            ->assertOk()->assertJson(['ok' => true, 'data' => ['name' => 'Savon noir', 'status' => 'active']]);
    }

    public static function invalidProducts(): array
    {
        return [
            'missing name' => [['name' => ''], 'name'],
            'name too long' => [['name' => str_repeat('n', 61)], 'name'],
            'description too long' => [['description' => str_repeat('d', 161)], 'description'],
            'unknown category' => [['category' => 'casino'], 'category'],
            'negative price' => [['price' => '-1', 'promo_price' => ''], 'price'],
            'promo not lower' => [['price' => '50', 'promo_price' => '50'], 'promo_price'],
            'promo without price' => [['price' => '', 'promo_price' => '10'], 'price'],
            'unknown currency' => [['currency' => 'JPY'], 'currency'],
            'offer too long' => [['offer' => str_repeat('o', 41)], 'offer'],
            'cta too long' => [['cta' => str_repeat('c', 31)], 'cta'],
            'unknown status' => [['status' => 'deleted'], 'status'],
            'too many photos' => [['photo_count' => 5], 'photo_count'],
        ];
    }

    #[DataProvider('invalidProducts')]
    public function test_invalid_products_are_rejected(array $overrides, string $field): void
    {
        $this->postJson('/app/products/validate', $this->validProduct($overrides))
            ->assertStatus(422)->assertJsonValidationErrors([$field]);
    }

    public function test_product_validation_messages_are_localised(): void
    {
        foreach (['ar', 'fr', 'en'] as $locale) {
            app()->setLocale($locale);
            $expected = __('products.errors.status');
            $this->withSession(['locale' => $locale])
                ->postJson('/app/products/validate', $this->validProduct(['status' => 'nope']))
                ->assertStatus(422)
                ->assertJsonPath('errors.status.0', $expected);
        }
    }
}
