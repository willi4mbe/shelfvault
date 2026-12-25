<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Item;
use App\Services\ExternalServices\ExternalServiceSettings;
use App\Services\Metadata\Providers\LocalItemBarcodeLookupProvider;
use App\Services\Metadata\Providers\UpcItemDbBarcodeLookupProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminBarcodeLookupTest extends TestCase
{
    private string $defaultLockPath;

    private string $databasePath;

    private string $lockPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->defaultLockPath = storage_path('framework/testing/default-installed.lock');
        $this->databasePath = storage_path('framework/testing/shelfvault-barcode.sqlite');
        $this->lockPath = storage_path('framework/testing/shelfvault-barcode.lock');

        File::delete($this->defaultLockPath);
        File::ensureDirectoryExists(dirname($this->databasePath));
        File::ensureDirectoryExists(dirname($this->lockPath));
        File::delete($this->databasePath);
        File::delete($this->lockPath);
        File::put($this->databasePath, '');
        File::put($this->lockPath, now()->toIso8601String());

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => $this->databasePath,
            'session.driver' => 'file',
            'session.files' => storage_path('framework/testing/sessions'),
            'shelfvault.installer.lock_path' => $this->lockPath,
            'barcode.providers' => [LocalItemBarcodeLookupProvider::class],
        ]);

        Storage::fake('public');
        File::ensureDirectoryExists(config('session.files'));

        DB::purge('sqlite');
        DB::reconnect('sqlite');
        $this->artisan('migrate', [
            '--database' => 'sqlite',
            '--force' => true,
            '--no-interaction' => true,
        ])->assertExitCode(0);

        User::query()->create([
            'name' => 'Admin',
            'login' => 'admin',
            'email' => 'admin@example.test',
            'password' => 'correct-horse-battery',
            'preferred_locale' => 'en',
        ]);
    }

    protected function tearDown(): void
    {
        File::delete($this->defaultLockPath);
        File::delete($this->databasePath);
        File::delete($this->lockPath);

        parent::tearDown();
    }

    public function test_guest_is_blocked_from_the_barcode_lookup_endpoint(): void
    {
        $this->postJson(route('admin.collection.barcode-lookup'), [
            'barcode' => '1234567890123',
        ])->assertUnauthorized();
    }

    public function test_admin_receives_a_normalized_no_source_response_in_english(): void
    {
        config(['barcode.providers' => []]);

        $this->actingAs(User::query()->first())
            ->postJson(route('admin.collection.barcode-lookup'), [
                'barcode' => '1234567890123',
            ])
            ->assertOk()
            ->assertJsonStructure([
                'status',
                'message',
                'source',
                'data',
            ])
            ->assertJsonPath('status', 'no_source')
            ->assertJsonPath('message', __('admin.collection.metadata.barcode_source_unavailable'));
    }

    public function test_admin_receives_a_normalized_no_source_response_in_french(): void
    {
        app()->setLocale('fr');
        User::query()->first()->forceFill(['preferred_locale' => 'fr'])->save();
        config(['barcode.providers' => []]);

        $this->actingAs(User::query()->first())
            ->postJson(route('admin.collection.barcode-lookup'), [
                'barcode' => '1234567890123',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'no_source')
            ->assertJsonPath('message', __('admin.collection.metadata.barcode_source_unavailable'));
    }

    public function test_barcode_lookup_requires_a_barcode(): void
    {
        $this->actingAs(User::query()->first())
            ->postJson(route('admin.collection.barcode-lookup'), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['barcode']);
    }

    public function test_admin_receives_local_collection_metadata_when_a_matching_barcode_exists(): void
    {
        Storage::disk('public')->put('covers/local-lookup.jpg', 'cover-bytes');

        Item::factory()->film()->create([
            'title' => 'Local lookup title',
            'original_title' => 'Original local lookup title',
            'release_year' => 2005,
            'barcode' => '1234567890123',
            'cover_path' => 'covers/local-lookup.jpg',
            'physical_format' => 'dvd',
            'edition' => 'Collector',
            'region' => 'B',
            'condition' => 'good',
            'location' => 'Shelf A',
            'status' => 'owned',
            'description' => 'Local description',
            'runtime_minutes' => 120,
            'director' => 'Director Name',
            'studio' => 'Studio Name',
            'genres' => ['Action'],
            'cast_members' => ['Actor One'],
        ]);

        $this->actingAs(User::query()->first())
            ->postJson(route('admin.collection.barcode-lookup'), [
                'barcode' => '1234567890123',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'found')
            ->assertJsonPath('data.title', 'Local lookup title')
            ->assertJsonPath('data.cover_path', 'covers/local-lookup.jpg')
            ->assertJsonPath('data.cover_url', Storage::disk('public')->url('covers/local-lookup.jpg'))
            ->assertJsonPath('data.description', 'Local description');
    }

    public function test_online_barcode_lookup_sends_nothing_until_it_is_enabled(): void
    {
        config(['barcode.providers' => [UpcItemDbBarcodeLookupProvider::class]]);
        Http::fake();

        $this->lookupBarcode()->assertJsonPath('status', 'no_source');

        Http::assertNothingSent();
    }

    public function test_online_barcode_lookup_returns_a_searchable_title(): void
    {
        $this->enableOnlineLookup();
        Http::fake(['api.upcitemdb.com/*' => Http::response(['items' => [
            ['title' => 'Alien: Director\'s Cut (Remastered) - Blu-ray + Digital', 'images' => ['http://shop.example/a.jpg']],
        ]])]);

        $this->lookupBarcode()
            ->assertOk()
            ->assertJsonPath('status', 'found')
            ->assertJsonPath('data.title', 'Alien: Director\'s Cut')
            ->assertJsonPath('data.type', 'film')
            ->assertJsonMissingPath('data.cover_url');
    }

    public function test_online_barcode_lookup_handles_unknown_codes_and_quota(): void
    {
        $this->enableOnlineLookup();
        Http::fakeSequence()->push(['items' => []])->push([], 429);

        $this->lookupBarcode()->assertOk()->assertJsonPath('status', 'not_found');
        // An unknown code is remembered for a day, so it does not use the quota again.
        $this->lookupBarcode()->assertOk()->assertJsonPath('status', 'not_found');
        Http::assertSentCount(1);

        $this->lookupBarcode('4006381333931')->assertStatus(429)
            ->assertJsonPath('message', __('admin.collection.metadata.barcode_quota'));
    }

    public function test_paid_lookup_uses_the_admins_token_and_reports_its_quota(): void
    {
        config(['barcode.providers' => [\App\Services\Metadata\Providers\EanSearchBarcodeLookupProvider::class]]);
        $settings = app(ExternalServiceSettings::class);
        $settings->set('ean_search', 'enabled', '1', false);
        Http::fakeSequence()->push([['ean' => '4006381333931', 'name' => 'Le Voyage - DVD']])->push('', 402);

        $this->lookupBarcode('4006381333931')->assertJsonPath('status', 'no_source');
        $settings->set('ean_search', 'token', 'my-token', true);

        $this->lookupBarcode('4006381333931')->assertOk()->assertJsonPath('data.title', 'Le Voyage');
        Http::assertSent(fn ($request): bool => $request['token'] === 'my-token' && $request['ean'] === '4006381333931');
        $this->lookupBarcode('883929000128')->assertStatus(429);
    }

    public function test_scanning_is_available_without_any_online_service(): void
    {
        $this->actingAs(User::query()->first())
            ->get(route('admin.collection.create'))
            ->assertOk()
            ->assertSee('openScanner()', false)
            ->assertSee('x-ref="scannerVideo"', false)
            ->assertSee(__('admin.collection.lookup.search_by_barcode'));
    }

    public function test_a_scanned_upc_matches_an_owned_item_saved_as_ean_and_says_so(): void
    {
        Http::fake();
        Item::factory()->film()->create(['title' => 'Heat', 'barcode' => '0883929000128']);

        $this->actingAs(User::query()->first())
            ->postJson(route('admin.collection.metadata.barcode.lookup'), ['mode' => 'barcode', 'barcode' => '883929000128', 'type' => 'film'])
            ->assertOk()
            ->assertJsonPath('message', __('admin.collection.metadata.already_owned', ['title' => 'Heat']))
            ->assertJsonPath('data.candidates.0.title', 'Heat');

        Http::assertNothingSent();
    }

    public function test_a_mistyped_barcode_is_refused_before_any_request(): void
    {
        $this->enableOnlineLookup();
        Http::fake();

        $this->actingAs(User::query()->first())
            ->postJson(route('admin.collection.metadata.barcode.lookup'), ['mode' => 'barcode', 'barcode' => '4006381333932'])
            ->assertStatus(422);

        Http::assertNothingSent();
    }

    private function enableOnlineLookup(): void
    {
        config(['barcode.providers' => [UpcItemDbBarcodeLookupProvider::class]]);
        app(ExternalServiceSettings::class)->set('upcitemdb', 'enabled', '1', false);
    }

    private function lookupBarcode(string $barcode = '1234567890123'): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs(User::query()->first())
            ->postJson(route('admin.collection.barcode-lookup'), ['barcode' => $barcode, 'type' => 'film']);
    }
}
