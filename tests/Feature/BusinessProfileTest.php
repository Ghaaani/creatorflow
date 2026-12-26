<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Phase 2 Business Profile: page shell, workspace configuration, the
 * stateless validation endpoint (incl. unsafe URLs) and the wizard/dashboard
 * integration hooks. Browser behaviour: tests/Browser/business-check.cjs.
 */
class BusinessProfileTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function pageJson(string $uri, string $id): array
    {
        $html = $this->get($uri)->assertOk()->getContent();
        $this->assertSame(1, preg_match('#<script type="application/json" id="'.$id.'">(.*?)</script>#s', $html, $m));

        return json_decode($m[1], true, flags: JSON_THROW_ON_ERROR);
    }

    private function valid(array $overrides = []): array
    {
        return array_replace_recursive([
            'name' => 'Atlas Parfums', 'category' => 'perfume', 'tagline' => '', 'description' => '',
            'brand' => ['mode' => 'custom', 'primary' => '#0E5E4E', 'secondary' => '#F4EBDD', 'accent' => ''],
            'contact' => ['phone' => '05 22 47 60 31', 'whatsapp' => '+212 0 00 00 00 00', 'email' => 'hello@atlas.ma', 'website' => 'https://atlas.ma/'],
            'address' => '', 'city' => 'Fès',
            'social' => ['facebook' => '', 'instagram' => 'atlas.parfums', 'tiktok' => '', 'other' => ''],
            'language' => 'fr', 'tone' => 'luxury', 'ad_contact' => 'instagram', 'audience' => '', 'instructions' => '', 'has_logo' => true,
        ], $overrides);
    }

    public function test_page_renders_in_every_locale_with_empty_state_and_form(): void
    {
        foreach (['ar' => 'rtl', 'fr' => 'ltr', 'en' => 'ltr'] as $locale => $dir) {
            app()->setLocale($locale);
            $this->get("/app/business?lang=$locale")->assertOk()
                ->assertSee('<html lang="'.$locale.'" dir="'.$dir.'">', false)
                ->assertSee('data-business-empty', false)
                ->assertSee('data-business-form', false)
                ->assertSee(__('business.store_note'))
                ->assertSee(__('business.try_example'));
        }
    }

    public function test_form_has_all_fields_and_only_two_are_required(): void
    {
        $html = $this->get('/app/business?lang=fr')->getContent();
        foreach (['name', 'category', 'tagline', 'description', 'brand.mode', 'brand.primary', 'brand.secondary', 'brand.accent',
            'contact.phone', 'contact.whatsapp', 'contact.email', 'contact.website', 'address', 'city',
            'social.facebook', 'social.instagram', 'social.tiktok', 'social.other', 'language', 'tone', 'ad_contact', 'audience', 'instructions'] as $f) {
            $this->assertStringContainsString('name="'.$f.'"', $html, "Missing field $f");
        }
        $this->assertSame(2, substr_count($html, 'aria-required="true"'));
        // SVG (scriptable) logos are not accepted.
        $this->assertSame(1, preg_match('#<input type="file"[^>]*id="bz-logo"[^>]*>#', $html, $logo));
        $this->assertStringContainsString('accept="image/png,image/jpeg,image/webp"', $logo[0]);
        $this->assertStringNotContainsString('svg', $logo[0]);
        $this->assertStringContainsString('<meta name="csrf-token"', $html);
    }

    public function test_workspace_config_has_business_store_presets_and_flagged_demo_profile(): void
    {
        $cfg = $this->pageJson('/app?lang=fr', 'cf-workspace-config')['businessStore'];
        $this->assertSame('cf.business.v1', $cfg['key']);
        $this->assertCount(7, $cfg['presets']);
        foreach ($cfg['presets'] as $p) {
            foreach (['primary', 'secondary', 'accent'] as $k) {
                $this->assertMatchesRegularExpression('/^#[0-9A-Fa-f]{6}$/', $p[$k]);
            }
        }
        $demo = $cfg['demo'];
        $this->assertSame('Dar Al Misk', $demo['name']);
        $this->assertStringContainsString('example', $demo['contact']['email'], 'Demo contact data must be obviously fictional');
        $this->assertStringContainsString('example', $demo['contact']['website']);
    }

    public function test_valid_profile_passes_stateless_validation(): void
    {
        $this->postJson('/app/business/validate', $this->valid())->assertOk()->assertJson(['ok' => true]);
        // Minimal profile: only name and category.
        $this->postJson('/app/business/validate', ['name' => 'Ma Boutique', 'category' => 'fashion', 'brand' => ['mode' => 'auto'], 'tone' => 'auto', 'ad_contact' => 'none'])->assertOk();
    }

    public static function invalid(): array
    {
        return [
            'missing name' => [['name' => ''], 'name'],
            'unknown category' => [['category' => 'casino'], 'category'],
            'bad colour' => [['brand' => ['primary' => 'red']], 'brand.primary'],
            'custom without primary' => [['brand' => ['primary' => '']], 'brand.primary'],
            'bad phone' => [['contact' => ['phone' => 'call me']], 'contact.phone'],
            'whatsapp without country code' => [['contact' => ['whatsapp' => '0612345678']], 'contact.whatsapp'],
            'bad email' => [['contact' => ['email' => 'not-an-email']], 'contact.email'],
            'javascript website' => [['contact' => ['website' => 'javascript:alert(1)']], 'contact.website'],
            'data url other link' => [['social' => ['other' => 'data:text/html,<script>alert(1)</script>']], 'social.other'],
            'script in handle' => [['social' => ['instagram' => '<script>']], 'social.instagram'],
            'handle with url' => [['social' => ['facebook' => 'https://evil.example/x']], 'social.facebook'],
            'unknown tone' => [['tone' => 'angry'], 'tone'],
            'unknown ad contact' => [['ad_contact' => 'fax'], 'ad_contact'],
            'description too long' => [['description' => str_repeat('d', 301)], 'description'],
            'instructions too long' => [['instructions' => str_repeat('i', 301)], 'instructions'],
        ];
    }

    #[DataProvider('invalid')]
    public function test_invalid_profiles_are_rejected(array $overrides, string $field): void
    {
        $this->postJson('/app/business/validate', $this->valid($overrides))->assertStatus(422)->assertJsonValidationErrors([$field]);
    }

    public function test_validation_messages_are_localised(): void
    {
        foreach (['ar', 'fr', 'en'] as $locale) {
            app()->setLocale($locale);
            $this->withSession(['locale' => $locale])
                ->postJson('/app/business/validate', $this->valid(['contact' => ['whatsapp' => '0612']]))
                ->assertStatus(422)
                ->assertJsonPath('errors', fn ($e) => ($e['contact.whatsapp'][0] ?? null) === __('business.errors.whatsapp'));
        }
    }

    public function test_wizard_offers_tone_and_branding_panel_and_accepts_post_overrides(): void
    {
        app()->setLocale('fr');
        $html = $this->get('/app/create?lang=fr')->assertOk()->getContent();
        $this->assertStringContainsString('data-brand-panel', $html);
        $this->assertStringContainsString('name="prefs.brand_colors"', $html);
        $this->assertStringContainsString('name="prefs.contact"', $html);
        foreach (['auto', 'professional', 'elegant', 'friendly', 'energetic', 'luxury'] as $tone) {
            $this->assertStringContainsString('name="prefs.tone" value="'.$tone.'"', $html);
        }
        $brief = [
            'category' => 'perfume',
            'product' => ['name' => 'Oud', 'currency' => 'MAD'],
            'prefs' => ['language' => 'fr', 'objective' => 'launch', 'format' => 'portrait', 'style' => 'auto', 'tone' => 'luxury', 'brand_colors' => 'category', 'contact' => 'none'],
        ];
        $this->postJson('/app/create/validate', $brief)->assertOk();
        $brief['prefs']['tone'] = 'shouty';
        $this->postJson('/app/create/validate', $brief)->assertStatus(422)->assertJsonValidationErrors(['prefs.tone']);
    }

    public function test_dashboard_and_history_integrate_the_profile(): void
    {
        $this->get('/app?lang=fr')->assertOk()
            ->assertSee('data-dash-business', false)
            ->assertSee('data-dash-setup', false)
            ->assertSee('href="'.route('app.business').'"', false);
        $this->get('/app/history?lang=fr')->assertOk()->assertSee('value="group:business"', false)->assertSee('value="profile_saved"', false);
    }
}
