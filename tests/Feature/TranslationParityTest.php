<?php

namespace Tests\Feature;

use Illuminate\Support\Arr;
use Tests\TestCase;

/**
 * Every interface string must exist in Arabic, French and English.
 */
class TranslationParityTest extends TestCase
{
    public function test_all_locales_define_the_same_translation_keys(): void
    {
        $locales = array_keys(config('creatorflow.ui_locales'));
        $files = array_map('basename', glob(lang_path('fr').'/*.php'));
        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $keys = [];
            foreach ($locales as $locale) {
                $path = lang_path("$locale/$file");
                $this->assertFileExists($path, "Missing lang/$locale/$file");
                $keys[$locale] = array_keys(Arr::dot(require $path));
                sort($keys[$locale]);
            }

            foreach ($locales as $locale) {
                $this->assertSame(
                    $keys['fr'],
                    $keys[$locale],
                    "lang/$locale/$file keys differ from lang/fr/$file: ".
                    implode(', ', array_merge(array_diff($keys['fr'], $keys[$locale]), array_diff($keys[$locale], $keys['fr'])))
                );
            }
        }
    }
}
