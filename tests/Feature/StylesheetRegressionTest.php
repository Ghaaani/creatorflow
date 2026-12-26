<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Source-level guards for CSS regressions found in the Phase 2 audit.
 * The real layout checks run in a browser: see tests/Browser/layout-check.cjs.
 */
class StylesheetRegressionTest extends TestCase
{
    private function scss(string $file): string
    {
        return file_get_contents(resource_path("scss/$file"));
    }

    public function test_footer_list_and_link_styles_do_not_leak_into_dropdowns(): void
    {
        // Only the .cf-footer { ... } block (the footer contains a language dropdown).
        $this->assertSame(1, preg_match('/^\.cf-footer \{.*?^\}/ms', $this->scss('_layout-public.scss'), $m));
        $footer = $m[0];

        // A bare `.cf-footer ul { display: grid }` forced the closed language
        // menu visible off-screen and caused horizontal scrolling.
        $this->assertStringContainsString('ul:not(.dropdown-menu)', $footer);
        $this->assertStringContainsString('a:not(.dropdown-item)', $footer);
        $this->assertDoesNotMatchRegularExpression('/^\s+ul\s*\{/m', $footer);
        $this->assertDoesNotMatchRegularExpression('/^\s+a\s*\{/m', $footer);
    }

    public function test_flex_utilities_used_in_views_are_defined(): void
    {
        $css = $this->scss('_base.scss');

        $this->assertMatchesRegularExpression('/\.min-w-0\s*\{\s*min-width:\s*0/', $css);
        $this->assertMatchesRegularExpression('/\.flex-none\s*\{\s*flex:\s*none/', $css);
    }

    public function test_collapsed_navbar_styles_match_the_xxl_breakpoint(): void
    {
        $this->assertStringContainsString(
            "@media (max-width: 1399.98px) {\n    .cf-navbar .navbar-collapse",
            $this->scss('_layout-public.scss')
        );
    }
}
