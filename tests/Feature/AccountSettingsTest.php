<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Phase 2 Account settings, Language and Security screens: rendering,
 * stateless validation, the interface-language preference (session locale)
 * and the guarantees that no password or credential can be submitted or
 * stored. Browser behaviour: tests/Browser/settings-check.cjs.
 */
class AccountSettingsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function valid(array $overrides = []): array
    {
        return array_replace_recursive([
            'display_name' => 'Amina El Idrissi',
            'role' => 'Gérante',
            'avatar_color' => '#0E6B5C',
            'prefs' => ['text_size' => 'large', 'density' => 'compact', 'motion' => 'reduce'],
        ], $overrides);
    }

    public static function pages(): array
    {
        return [
            'account' => ['/app/settings', 'app.settings'],
            'language' => ['/app/settings/language', 'app.settings.language'],
            'security' => ['/app/settings/security', 'app.settings.security'],
        ];
    }

    #[DataProvider('pages')]
    public function test_settings_pages_render_in_every_locale_with_section_navigation(string $uri, string $route): void
    {
        foreach (['ar' => 'rtl', 'fr' => 'ltr', 'en' => 'ltr'] as $locale => $dir) {
            app()->setLocale($locale);
            $html = $this->get("$uri?lang=$locale")->assertOk()
                ->assertSee('<html lang="'.$locale.'" dir="'.$dir.'">', false)
                ->assertSee(__('settings.demo_badge'))
                ->getContent();
            $this->assertSame(1, preg_match('#<a href="'.preg_quote(route($route), '#').'" class="cf-set-tab active"\s+aria-current="page"#', $html), "Active tab on $uri");
            $this->assertSame(1, substr_count($html, 'class="cf-set-tab active"'), 'Exactly one active tab');
            $this->assertSame(3, substr_count($html, 'class="cf-set-tab '));
        }
    }

    public function test_profile_menu_entry_opens_account_settings(): void
    {
        $this->get('/app/profile')->assertRedirect('/app/settings');
        $this->get('/app?lang=fr')->assertOk()
            ->assertSee('href="'.route('app.settings').'"', false)
            ->assertSee('data-account-initials', false)
            ->assertSee('data-account-name', false)
            ->assertSee('data-account-first', false);
    }

    public function test_account_page_has_identity_and_display_fields_and_a_locked_fictional_email(): void
    {
        $html = $this->get('/app/settings?lang=fr')->assertOk()->getContent();
        foreach (['display_name', 'role', 'avatar_color', 'prefs.text_size', 'prefs.density', 'prefs.motion'] as $f) {
            $this->assertStringContainsString('name="'.$f.'"', $html, "Missing $f");
        }
        $this->assertSame(6, substr_count($html, 'name="avatar_color"'));
        $this->assertMatchesRegularExpression('#<input type="email"[^>]*value="salma@example\.org"[^>]*readonly#', $html);
        $this->assertStringNotContainsString('type="password"', $html);
        $this->assertStringContainsString('<meta name="csrf-token"', $html);
    }

    public function test_security_page_is_a_visual_preview_that_cannot_submit_passwords(): void
    {
        $html = $this->get('/app/settings/security?lang=fr')->assertOk()->getContent();
        $this->assertStringContainsString('data-preview-banner', $html);
        $this->assertStringContainsString('<fieldset disabled', $html);
        preg_match_all('#<input type="password"[^>]*>#', $html, $m);
        $this->assertCount(3, $m[0]);
        foreach ($m[0] as $input) {
            $this->assertStringContainsString('disabled', $input);
            $this->assertStringNotContainsString(' name=', $input, 'Password inputs must not be submittable');
        }
        $this->assertDoesNotMatchRegularExpression('#<form[^>]*>.*type="password"#s', $html, 'No form wraps the password preview');
        $this->assertStringContainsString('data-action="reset-demo"', $html);
    }

    public function test_workspace_config_has_account_store_without_sensitive_fields(): void
    {
        $html = $this->get('/app?lang=fr')->getContent();
        preg_match('#<script type="application/json" id="cf-workspace-config">(.*?)</script>#s', $html, $m);
        $cfg = json_decode($m[1], true, flags: JSON_THROW_ON_ERROR);
        $store = $cfg['accountStore'];
        $this->assertSame('cf.account.v1', $store['key']);
        $this->assertCount(6, $store['colors']);
        $this->assertSame(['display_name', 'role', 'avatar_color', 'prefs'], array_keys($store['defaults']));
        $this->assertSame('Salma Benali', $store['defaults']['display_name']);
        $json = json_encode($store);
        foreach (['password', 'email', 'token', 'secret'] as $word) {
            $this->assertStringNotContainsString($word, $json);
        }
        $this->assertSame(route('app.settings.validate'), $cfg['urls']['settingsValidate']);
    }

    public function test_valid_settings_pass_and_only_whitelisted_fields_are_returned(): void
    {
        $res = $this->postJson('/app/settings/validate', $this->valid(['password' => 'hunter2', 'email' => 'x@y.z']))->assertOk();
        $data = $res->json('data');
        $this->assertSame(['display_name', 'role', 'avatar_color', 'prefs'], array_keys($data));
        $this->assertStringNotContainsString('hunter2', $res->getContent());
        // Arabic name, no role.
        $this->postJson('/app/settings/validate', $this->valid(['display_name' => 'أمينة الإدريسي', 'role' => '']))->assertOk();
    }

    public static function invalid(): array
    {
        return [
            'missing name' => [['display_name' => ''], 'display_name'],
            'short name' => [['display_name' => 'A'], 'display_name'],
            'long name' => [['display_name' => str_repeat('n', 61)], 'display_name'],
            'markup in name' => [['display_name' => '<img src=x onerror=alert(1)>'], 'display_name'],
            'control char in name' => [['display_name' => "Amina\u{0007}"], 'display_name'],
            'long role' => [['role' => str_repeat('r', 41)], 'role'],
            'markup in role' => [['role' => '<script>'], 'role'],
            'unknown colour' => [['avatar_color' => '#FF0000'], 'avatar_color'],
            'unknown text size' => [['prefs' => ['text_size' => 'huge']], 'prefs.text_size'],
            'unknown density' => [['prefs' => ['density' => 'tiny']], 'prefs.density'],
            'unknown motion' => [['prefs' => ['motion' => 'wild']], 'prefs.motion'],
        ];
    }

    #[DataProvider('invalid')]
    public function test_invalid_settings_are_rejected(array $overrides, string $field): void
    {
        $this->postJson('/app/settings/validate', $this->valid($overrides))->assertStatus(422)->assertJsonValidationErrors([$field]);
    }

    public function test_validation_messages_are_localised(): void
    {
        foreach (['ar', 'fr', 'en'] as $locale) {
            app()->setLocale($locale);
            $this->withSession(['locale' => $locale])
                ->postJson('/app/settings/validate', $this->valid(['display_name' => '']))
                ->assertStatus(422)
                ->assertJsonPath('errors.display_name.0', __('settings.errors.name_required'));
        }
    }

    public function test_interface_language_preference_switches_locale_and_direction(): void
    {
        $this->post('/app/settings/language', ['ui_locale' => 'en'])
            ->assertRedirect(route('app.settings.language'))
            ->assertSessionHas('locale', 'en');
        app()->setLocale('en');
        $this->get('/app/settings/language')->assertOk()
            ->assertSee('<html lang="en" dir="ltr">', false)
            ->assertSee('name="ui_locale" value="en" checked', false);

        $this->post('/app/settings/language', ['ui_locale' => 'ar'])->assertSessionHas('locale', 'ar');
        $this->get('/app')->assertSee('<html lang="ar" dir="rtl">', false);

        // The flash confirmation is shown in the newly chosen language.
        $this->followingRedirects()->post('/app/settings/language', ['ui_locale' => 'fr'])
            ->assertSee('<html lang="fr" dir="ltr">', false)
            ->assertSee('data-language-saved', false)
            ->assertSee('Langue de l’interface enregistrée.');
    }

    public function test_automatic_language_forgets_the_choice_and_follows_the_browser(): void
    {
        $this->withSession(['locale' => 'fr'])
            ->post('/app/settings/language', ['ui_locale' => 'auto'])
            ->assertSessionMissing('locale');
        $this->get('/app/settings/language', ['Accept-Language' => 'en-GB,en;q=0.9'])
            ->assertSee('<html lang="en" dir="ltr">', false)
            ->assertSee('name="ui_locale" value="auto" checked', false);
        $this->get('/app', ['Accept-Language' => 'de-DE'])->assertSee('<html lang="ar" dir="rtl">', false);
    }

    public function test_invalid_language_is_rejected_and_keeps_the_current_locale(): void
    {
        $this->withSession(['locale' => 'fr'])
            ->from('/app/settings/language')
            ->post('/app/settings/language', ['ui_locale' => 'de'])
            ->assertRedirect('/app/settings/language')
            ->assertSessionHasErrors('ui_locale')
            ->assertSessionHas('locale', 'fr');
    }

    public function test_top_bar_language_menu_and_settings_share_the_same_preference(): void
    {
        $this->get('/app/products?lang=en')->assertOk();
        app()->setLocale('en');
        $this->get('/app/settings/language')->assertSee('name="ui_locale" value="en" checked', false);
    }

    public function test_language_page_separates_interface_and_post_languages(): void
    {
        app()->setLocale('fr');
        $html = $this->get('/app/settings/language?lang=fr')->assertOk()->getContent();
        $this->assertStringContainsString(__('settings.language.ui_title'), $html);
        $this->assertStringContainsString(__('settings.language.post_title'), $html);
        $this->assertStringContainsString('data-post-language', $html);
        $this->assertStringContainsString('href="'.route('app.business').'"', $html);
        foreach (['ar', 'ary', 'fr', 'en'] as $code) {
            $this->assertStringContainsString(__("options.languages.$code"), $html);
        }
        // Interface choices: automatic + the three UI locales only (no Darija UI).
        $this->assertSame(4, substr_count($html, 'name="ui_locale"'));
        $this->assertStringContainsString('lang="ar" dir="rtl"', $html);
    }
}
