<?php

namespace Tests\Feature;

use Tests\TestCase;

class ThemeTest extends TestCase
{
    public function test_theme_names_exist_in_every_language(): void
    {
        foreach (array_keys(config('shelfvault.locales')) as $locale) {
            $this->assertSame(['auto', 'light', 'dark'], array_keys(__('library.theme', [], $locale)));
        }
    }

    public function test_every_page_layout_applies_the_theme_before_the_styles(): void
    {
        foreach (['library/layout', 'admin/layout', 'install/layout', 'credits'] as $view) {
            $source = (string) file_get_contents(resource_path("views/{$view}.blade.php"));

            $this->assertMatchesRegularExpression("/@include\('partials\.(app-head|theme)'\).*@vite/s", $source, $view);
        }

        $this->assertStringContainsString('dataset.theme', view('partials.app-head')->render());
    }
}
