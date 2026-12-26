<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Phase 2 creation wizard: page rendering, configuration handed to the
 * browser, the stateless brief validation endpoint and the Results hand-off.
 */
class CreateWizardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function config(string $uri = '/app/create?lang=fr'): array
    {
        $html = $this->get($uri)->assertOk()->getContent();
        $this->assertSame(1, preg_match('#<script type="application/json" id="cf-wizard-config">(.*?)</script>#s', $html, $m));

        return json_decode($m[1], true, flags: JSON_THROW_ON_ERROR);
    }

    private function validBrief(array $overrides = []): array
    {
        return array_replace_recursive([
            'category' => 'perfume',
            'product' => [
                'name' => 'Oud Royal', 'description' => 'Notes d’oud et d’ambre.', 'price' => '450', 'promo_price' => '',
                'currency' => 'MAD', 'offer' => '', 'cta' => '', 'photo_count' => 1,
            ],
            'prefs' => ['language' => 'ary', 'objective' => 'launch', 'format' => 'portrait', 'style' => 'auto', 'instructions' => ''],
        ], $overrides);
    }

    public static function locales(): array
    {
        return ['ar' => ['ar', 'rtl'], 'fr' => ['fr', 'ltr'], 'en' => ['en', 'ltr']];
    }

    #[DataProvider('locales')]
    public function test_wizard_renders_four_steps_in_each_locale(string $locale, string $dir): void
    {
        app()->setLocale($locale);
        $response = $this->get("/app/create?lang=$locale")->assertOk()
            ->assertSee('<html lang="'.$locale.'" dir="'.$dir.'">', false)
            ->assertSee('data-wizard', false)
            ->assertSee('<meta name="csrf-token"', false);

        foreach ([1, 2, 3, 4] as $n) {
            $response->assertSee('data-step="'.$n.'"', false);
        }
        foreach (['business', 'product', 'preferences', 'review'] as $key) {
            $response->assertSee(__("wizard.steps.$key"));
        }
        $response->assertSee(__('wizard.step4.generate'))
            ->assertSee(__('wizard.step4.demo_badge'))
            ->assertSee(__('wizard.step4.demo_note'));
    }

    public function test_step_one_offers_the_seven_categories_and_preselects_the_account_business(): void
    {
        $html = $this->get('/app/create?lang=fr')->assertOk()->getContent();

        $this->assertSame(7, preg_match_all('/<input type="radio" name="category" value="([a-z]+)"/', $html, $m));
        $this->assertEqualsCanonicalizing(['perfume', 'fashion', 'restaurant', 'realestate', 'services', 'education', 'electronics'], $m[1]);
        $this->assertMatchesRegularExpression('/name="category" value="perfume" checked/', $html);
    }

    public function test_step_three_offers_languages_objectives_formats_and_styles_with_auto_style(): void
    {
        $html = $this->get('/app/create?lang=en')->getContent();

        foreach (['ar', 'ary', 'fr', 'en'] as $lang) {
            $this->assertStringContainsString('name="prefs.language" value="'.$lang.'"', $html);
        }
        foreach (['promotion', 'launch', 'awareness', 'announcement', 'engagement'] as $objective) {
            $this->assertStringContainsString('name="prefs.objective" value="'.$objective.'"', $html);
        }
        foreach (['portrait', 'square', 'story'] as $format) {
            $this->assertStringContainsString('name="prefs.format" value="'.$format.'"', $html);
        }
        foreach (['auto', 'elegant', 'modern', 'minimal', 'bold', 'warm', 'fresh'] as $style) {
            $this->assertStringContainsString('name="prefs.style" value="'.$style.'"', $html);
        }
    }

    public function test_browser_config_has_defaults_categories_and_no_secrets(): void
    {
        $cfg = $this->config();

        $this->assertSame('perfume', $cfg['accountCategory']);
        $this->assertCount(7, $cfg['categories']);
        $this->assertSame(['language' => 'fr', 'objective' => 'launch', 'format' => 'portrait', 'style' => 'auto', 'currency' => 'MAD'], $cfg['defaults']);
        $this->assertSame(4, $cfg['limits']['photos']);
        foreach ($cfg['categories'] as $category) {
            $this->assertCount(3, $category['layouts']);
            $this->assertCount(3, array_unique(array_column($category['layouts'], 'layout')), 'Each category must offer 3 distinct layouts');
        }
        $this->assertStringNotContainsStringIgnoringCase('app_key', json_encode($cfg));
        $this->assertStringNotContainsString(config('app.key'), json_encode($cfg));
    }

    public function test_default_post_language_follows_the_interface_language(): void
    {
        $this->assertSame('ar', $this->config('/app/create?lang=ar')['defaults']['language']);
        $this->assertSame('en', $this->config('/app/create?lang=en')['defaults']['language']);
    }

    public function test_dashboard_product_shortcut_preselects_the_product(): void
    {
        // The id is handed to the browser product store, which decides whether it exists.
        $cfg = $this->config('/app/create?lang=fr&product=2');
        $this->assertSame('2', $cfg['initial']['product']);
        $this->assertSame('2', collect($cfg['productStore']['seeds'])->firstWhere('id', '2')['id']);

        $this->assertNull($this->config('/app/create?lang=fr&product=a%20b')['initial']['product']);
    }

    public function test_dashboard_create_action_opens_the_wizard(): void
    {
        $this->get('/app?lang=fr')->assertOk()->assertSee('href="'.route('app.create').'"', false);
    }

    // ---------- Stateless validation endpoint ----------

    public function test_a_valid_brief_passes_validation_without_storing_anything(): void
    {
        $this->postJson('/app/create/validate', $this->validBrief())
            ->assertOk()
            ->assertJson(['ok' => true, 'data' => ['category' => 'perfume', 'product' => ['name' => 'Oud Royal']]]);
    }

    public function test_prices_with_spaces_and_commas_are_accepted(): void
    {
        $this->postJson('/app/create/validate', $this->validBrief(['product' => ['price' => '3 200 000', 'promo_price' => '2 999 999,50']]))
            ->assertOk();
    }

    public static function invalidBriefs(): array
    {
        return [
            'missing name' => [['product' => ['name' => '']], 'product.name'],
            'name too short' => [['product' => ['name' => 'A']], 'product.name'],
            'name too long' => [['product' => ['name' => str_repeat('a', 61)]], 'product.name'],
            'description too long' => [['product' => ['description' => str_repeat('a', 161)]], 'product.description'],
            'negative price' => [['product' => ['price' => '-5']], 'product.price'],
            'price not a number' => [['product' => ['price' => 'abc']], 'product.price'],
            'promo not lower than price' => [['product' => ['price' => '100', 'promo_price' => '120']], 'product.promo_price'],
            'promo without price' => [['product' => ['price' => '', 'promo_price' => '80']], 'product.price'],
            'unknown currency' => [['product' => ['currency' => 'GBP']], 'product.currency'],
            'offer too long' => [['product' => ['offer' => str_repeat('a', 41)]], 'product.offer'],
            'cta too long' => [['product' => ['cta' => str_repeat('a', 31)]], 'product.cta'],
            'too many photos' => [['product' => ['photo_count' => 5]], 'product.photo_count'],
            'unknown category' => [['category' => 'casino'], 'category'],
            'unknown language' => [['prefs' => ['language' => 'de']], 'prefs.language'],
            'unknown objective' => [['prefs' => ['objective' => 'spam']], 'prefs.objective'],
            'unknown format' => [['prefs' => ['format' => 'banner']], 'prefs.format'],
            'unknown style' => [['prefs' => ['style' => 'neon']], 'prefs.style'],
            'instructions too long' => [['prefs' => ['instructions' => str_repeat('a', 301)]], 'prefs.instructions'],
        ];
    }

    #[DataProvider('invalidBriefs')]
    public function test_invalid_briefs_are_rejected(array $overrides, string $field): void
    {
        $this->postJson('/app/create/validate', $this->validBrief($overrides))
            ->assertStatus(422)
            ->assertJsonValidationErrors([$field]);
    }

    public function test_validation_messages_are_localised(): void
    {
        foreach (['fr', 'ar', 'en'] as $locale) {
            app()->setLocale($locale);
            $expected = __('wizard.errors.promo_lower');
            $this->withSession(['locale' => $locale])
                ->postJson('/app/create/validate', $this->validBrief(['product' => ['price' => '100', 'promo_price' => '150']]))
                ->assertStatus(422)
                ->assertJsonPath('errors', fn ($errors) => ($errors['product.promo_price'][0] ?? null) === $expected);
        }
    }

    public function test_validation_endpoint_only_accepts_post(): void
    {
        $this->get('/app/create/validate')->assertStatus(405);
    }

    // ---------- Results hand-off ----------

    public function test_results_from_wizard_render_demo_banners_and_config(): void
    {
        $this->get('/app/results?lang=fr&source=wizard&demo=cafe&format=story')
            ->assertOk()
            ->assertSee('data-wizard-results', false)
            ->assertSee('data-wizard-banner="demo"', false)
            ->assertSee('data-wizard-banner="empty"', false)
            ->assertSee('id="cf-wizard-config"', false)
            ->assertSee('data-format="story"', false)
            ->assertSee(__('wizard.results.demo_title', [], 'fr'));
    }

    public function test_results_without_wizard_source_are_unchanged(): void
    {
        $this->get('/app/results?lang=fr')
            ->assertOk()
            ->assertDontSee('data-wizard-results', false)
            ->assertDontSee('id="cf-wizard-config"', false)
            ->assertSee('data-format="portrait"', false);
    }

    public function test_results_ignore_unknown_formats(): void
    {
        $this->get('/app/results?lang=fr&format=<script>')
            ->assertOk()
            ->assertSee('data-format="portrait"', false)
            ->assertDontSee('data-format="<script>"', false);
    }

    public function test_design_templates_expose_preview_hooks(): void
    {
        $html = $this->get('/app/results?lang=fr')->getContent();
        foreach (['headline', 'cta', 'image', 'business', 'price-amount', 'price-currency', 'price-old', 'sub'] as $hook) {
            $this->assertStringContainsString('data-cfd="'.$hook.'"', $html, "Missing data-cfd=\"$hook\" hook");
        }
    }
}
