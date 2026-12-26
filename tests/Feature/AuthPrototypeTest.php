<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthPrototypeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public static function routesAndLabels(): array
    {
        return [
            'login' => ['/login', 'login'],
            'register' => ['/register', 'register'],
            'forgot' => ['/forgot-password', 'forgot'],
            'reset' => ['/reset-password', 'reset'],
        ];
    }

    #[DataProvider('routesAndLabels')]
    public function test_auth_prototype_is_localised_and_does_not_collect_credentials(string $path, string $screen): void
    {
        foreach (['ar' => 'rtl', 'fr' => 'ltr', 'en' => 'ltr'] as $locale => $dir) {
            $response = $this->get($path.'?lang='.$locale)->assertOk();
            $response->assertSee('<html lang="'.$locale.'" dir="'.$dir.'">', false)
                ->assertSee(__('auth_ui.'.$screen.'.title', [], $locale))
                ->assertSee(__('auth_ui.disabled_notice', [], $locale))
                ->assertSee(__('auth_ui.demo_action', [], $locale))
                ->assertSee('fieldset', false)
                ->assertSee('disabled', false)
                ->assertDontSee('<form', false);
        }
    }

    public function test_no_post_or_reset_token_endpoint_is_implemented(): void
    {
        $this->post('/login', ['email' => 'test@example.com', 'password' => 'sensitive'])->assertStatus(405);
        $this->post('/register', ['email' => 'test@example.com', 'password' => 'sensitive'])->assertStatus(405);
        $this->post('/forgot-password', ['email' => 'test@example.com'])->assertStatus(405);
        $this->post('/reset-password', ['token' => 'fake'])->assertStatus(405);
    }

    public function test_translation_structures_match(): void
    {
        $shape = fn (array $data) => array_keys($data);
        $original = require lang_path('en/auth_ui.php');
        foreach (['fr', 'ar'] as $lang) {
            $other = require lang_path($lang.'/auth_ui.php');
            $this->assertEqualsCanonicalizing($shape($original), $shape($other));
            foreach (['login', 'register', 'forgot', 'reset'] as $screen) {
                $this->assertSame(array_keys($original[$screen]), array_keys($other[$screen]));
                $this->assertCount(count($original[$screen]['fields']), $other[$screen]['fields']);
            }
        }
    }
}
