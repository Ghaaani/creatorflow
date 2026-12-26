<?php

namespace Tests\Feature;

use Tests\TestCase;

class HelpCenterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_help_page_renders_in_three_languages_and_directions(): void
    {
        foreach (['ar' => 'rtl', 'fr' => 'ltr', 'en' => 'ltr'] as $locale => $direction) {
            $this->get('/app/help?lang='.$locale)
                ->assertOk()
                ->assertSee('<html lang="'.$locale.'" dir="'.$direction.'">', false)
                ->assertSee(__('help.title'), false)
                ->assertSee('data-help-center', false)
                ->assertSee('data-help-search', false)
                ->assertSee('data-help-form', false);
        }
    }

    public function test_all_translations_share_the_same_keys_and_faq_structure(): void
    {
        $reference = require lang_path('en/help.php');
        foreach (['ar', 'fr', 'en'] as $locale) {
            $translation = require lang_path($locale.'/help.php');
            $this->assertSame(array_keys($reference), array_keys($translation));
            $this->assertCount(12, $translation['faqs']);
            $this->assertCount(5, $translation['topic_options']);
            foreach ($translation['faqs'] as $faq) {
                $this->assertCount(3, $faq);
                $this->assertContains($faq[0], ['basics', 'products', 'creations', 'account', 'billing']);
                $this->assertNotEmpty($faq[1]);
                $this->assertNotEmpty($faq[2]);
            }
        }
    }

    public function test_help_has_no_ticket_or_message_submission_endpoint(): void
    {
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('app.help.submit'));
        $this->get('/app/help?lang=fr')->assertOk()
            ->assertSee('data-help-form', false)
            ->assertSee('Aucun message', false);
    }
}
