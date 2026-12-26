<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Phase 2 prototype screens: rendering, localisation and the regressions
 * fixed after the Phase 2 audit (navbar breakpoint, regenerate modal title).
 */
class PrototypeScreensTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public static function screens(): array
    {
        return [
            'home' => ['/'],
            'login prototype' => ['/login'],
            'registration prototype' => ['/register'],
            'password recovery prototype' => ['/forgot-password'],
            'password reset prototype' => ['/reset-password'],
            'dashboard' => ['/app'],
            'creation wizard' => ['/app/create'],
            'products' => ['/app/products'],
            'product form' => ['/app/products/create'],
            'product details' => ['/app/products/1'],
            'my creations' => ['/app/creations'],
            'creation details' => ['/app/creations/ex-1'],
            'history' => ['/app/history'],
            'business profile' => ['/app/business'],
            'account settings' => ['/app/settings'],
            'language settings' => ['/app/settings/language'],
            'security settings' => ['/app/settings/security'],
            'help centre' => ['/app/help'],
            'results' => ['/app/results'],
            'results (café, French content)' => ['/app/results?demo=cafe'],
            'design gallery' => ['/prototype/designs'],
        ];
    }

    public static function locales(): array
    {
        return ['ar' => ['ar', 'rtl'], 'fr' => ['fr', 'ltr'], 'en' => ['en', 'ltr']];
    }

    #[DataProvider('screens')]
    public function test_screens_render_in_every_locale_with_the_right_direction(string $uri): void
    {
        foreach (self::locales() as [$locale, $dir]) {
            $url = $uri.(str_contains($uri, '?') ? '&' : '?').'lang='.$locale;

            $this->get($url)
                ->assertOk()
                ->assertSee('<html lang="'.$locale.'" dir="'.$dir.'">', false);
        }
    }

    public function test_arabic_is_the_default_interface_language(): void
    {
        $this->get('/', ['Accept-Language' => ''])
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false);
    }

    #[DataProvider('screens')]
    public function test_no_raw_translation_keys_are_rendered(string $uri): void
    {
        if (str_starts_with($uri, '/prototype')) {
            $this->markTestSkipped('Developer utility page, not translated.');
        }

        foreach (array_keys(self::locales()) as $locale) {
            $url = $uri.(str_contains($uri, '?') ? '&' : '?').'lang='.$locale;
            $html = $this->get($url)->getContent();
            $text = strip_tags(preg_replace('#<(script|style)\b.*?</\1>#s', '', $html));

            $this->assertDoesNotMatchRegularExpression(
                '/\b(common|marketing|app|options|designs|business|settings)\.[a-z_]+\.[a-z_.]+/',
                $text,
                "Untranslated key on {$url}"
            );
        }
    }

    public function test_regenerate_modal_title_can_name_each_proposal(): void
    {
        foreach (['ar', 'fr', 'en'] as $locale) {
            $response = $this->get('/app/results?lang='.$locale)->assertOk();

            // Each proposal's Regenerate button carries its letter...
            foreach (['A', 'B', 'C'] as $letter) {
                $response->assertSee('data-letter="'.$letter.'"', false);
            }

            // ...and the modal title has a localised template that JS fills in.
            app()->setLocale($locale);
            $template = __('app.results.regen_title', ['letter' => '__LETTER__']);
            $response->assertSee('data-title-template="'.e($template).'"', false);
            $this->assertStringContainsString('__LETTER__', $template);
        }
    }

    public function test_public_navbar_collapses_below_1400px(): void
    {
        // French labels do not fit an expanded navbar between 1200 and 1399 px.
        $this->get('/?lang=fr')
            ->assertOk()
            ->assertSee('navbar navbar-expand-xxl', false)
            ->assertDontSee('navbar-expand-xl ', false);
    }
}
