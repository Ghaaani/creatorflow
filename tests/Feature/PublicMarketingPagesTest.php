<?php

namespace Tests\Feature;

use Tests\TestCase;

class PublicMarketingPagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_public_pages_render_in_three_languages(): void
    {
        foreach (['ar' => 'rtl', 'fr' => 'ltr', 'en' => 'ltr'] as $locale => $direction) {
            foreach (['features', 'how-it-works', 'pricing', 'about', 'contact', 'faq'] as $path) {
                $this->get('/'.$path.'?lang='.$locale)
                    ->assertOk()
                    ->assertSee('<html lang="'.$locale.'" dir="'.$direction.'">', false)
                    ->assertDontSee('Screen planned');
            }
        }
    }

    public function test_pricing_does_not_invent_commercial_amounts(): void
    {
        $this->get('/pricing?lang=en')->assertOk()->assertSee('Price not set')->assertSee('No payment');
    }

    public function test_contact_is_copy_only_not_a_form_submission(): void
    {
        $this->get('/contact?lang=en')->assertOk()->assertSee('id="cf-public-contact-form"', false)->assertSee('Copy message');
    }

    public function test_faq_has_eight_questions(): void
    {
        $this->assertCount(8, trans('public_pages.faqs', [], 'fr'));
    }
}
