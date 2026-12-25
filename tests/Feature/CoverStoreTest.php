<?php

namespace Tests\Feature;

use App\Models\ExternalServiceSetting;
use App\Services\ExternalServices\ExternalServiceSettings;
use App\Services\Metadata\CoverStore;
use App\Services\Metadata\TmdbMovieSearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CoverStoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_real_images_are_stored_under_their_real_extension(): void
    {
        Storage::fake('public');
        $image = UploadedFile::fake()->image('cover.png', 10, 15);

        Http::fake([
            'https://93.184.216.34/cover.jpg' => Http::response((string) file_get_contents($image->getPathname()), 200, ['Content-Type' => 'image/jpeg']),
            'https://93.184.216.34/page.jpg' => Http::response('<script>alert(1)</script>', 200, ['Content-Type' => 'image/jpeg']),
        ]);

        $path = app(CoverStore::class)->import('https://93.184.216.34/cover.jpg', 'tmdb', 'The Matrix');

        $this->assertMatchesRegularExpression('#^covers/tmdb-the-matrix-[a-z0-9]{8}\.png$#', (string) $path);
        Storage::disk('public')->assertExists((string) $path);
        $this->assertNull(app(CoverStore::class)->import('https://93.184.216.34/page.jpg', 'tmdb', 'x'));
    }

    public function test_private_addresses_are_never_requested(): void
    {
        Http::fake();

        foreach (['http://127.0.0.1/a.jpg', 'http://192.168.1.1/a.jpg', 'http://[::1]/a.jpg', 'http://localhost/a.jpg', 'file:///etc/passwd'] as $url) {
            $this->assertNull(app(CoverStore::class)->import($url, 'lookup', 'x'));
        }

        Http::assertNothingSent();
    }

    public function test_a_disabled_provider_is_not_configured_even_with_a_saved_key(): void
    {
        $settings = app(ExternalServiceSettings::class);
        ExternalServiceSetting::query()->create(['service' => 'tmdb', 'key' => 'enabled', 'value' => '0', 'is_secret' => false]);

        $this->assertFalse($settings->isEnabled('tmdb'));
        $this->assertTrue($settings->isEnabled('igdb'));
        $this->assertFalse(app(TmdbMovieSearchService::class)->configured());
    }
}
