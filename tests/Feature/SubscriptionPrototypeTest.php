<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Phase 2 read-only subscription mock. No payments or credit mutations. */
class SubscriptionPrototypeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_subscription_page_renders_in_all_locales(): void
    {
        foreach (['ar' => 'rtl', 'fr' => 'ltr', 'en' => 'ltr'] as $locale => $direction) {
            $this->get('/app/subscription?lang='.$locale)->assertOk()
                ->assertSee('<html lang="'.$locale.'" dir="'.$direction.'">', false)
                ->assertSee(__('subscription.title', [], $locale))
                ->assertSee('data-subscription', false)
                ->assertSee('data-credits-current', false)
                ->assertSee('data-movement-filter', false)
                ->assertSee('data-plan-preview', false)
                ->assertSee(__('subscription.demo', [], $locale));
        }
    }

    public function test_balance_matches_existing_demo_user_and_prices_are_not_invented(): void
    {
        $user = \App\Support\Demo\DemoData::user();
        $html = $this->get('/app/subscription?lang=fr')->assertOk()->getContent();
        $this->assertStringContainsString('data-credits-current>'.$user['credits'].' <span>/ '.$user['credits_total'].'</span>', $html);
        $this->assertStringContainsString(__('subscription.price_pending'), $html);
        $this->assertSame(2, substr_count($html, 'data-plan-preview='));
        $this->assertSame(4, substr_count($html, 'data-movement='));
        $this->assertStringNotContainsString('data-payment-form', $html);
    }

    public function test_translation_keys_are_identical(): void
    {
        $base = array_keys(require base_path('lang/en/subscription.php'));
        foreach (['fr', 'ar'] as $locale) {
            $this->assertSame($base, array_keys(require base_path("lang/{$locale}/subscription.php")));
        }
    }
}
