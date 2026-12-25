<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\ItemLoan;
use App\Models\User;
use App\Services\Backups\BackupService;
use App\Services\ExternalServices\ExternalServiceSettings;
use App\Services\Library\LibrarySettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class WishlistAndDataTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'correct-horse-battery';

    private string $lockPath;

    private string $appRoot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->lockPath = storage_path('framework/testing/data-installed.lock');
        $this->appRoot = storage_path('framework/testing/data-app');
        File::deleteDirectory($this->appRoot);
        File::ensureDirectoryExists($this->appRoot);
        File::put($this->lockPath, 'installed');
        config(['shelfvault.installer.lock_path' => $this->lockPath, 'shelfvault.updates.app_root' => $this->appRoot]);
        Storage::fake('public');
        User::factory()->create(['password' => self::PASSWORD, 'preferred_locale' => 'en']);
    }

    protected function tearDown(): void
    {
        File::delete($this->lockPath);
        File::deleteDirectory($this->appRoot);
        parent::tearDown();
    }

    public function test_a_wished_item_stays_out_of_the_collection_until_acquired(): void
    {
        $this->admin()->post(route('admin.collection.store'), ['type' => 'film', 'title' => 'Dream Film', 'physical_format' => 'dvd', 'wishlist' => '1'])
            ->assertRedirect(route('admin.collection.index', ['wishlist' => 1]));

        $item = Item::wishlist()->sole();
        $this->get(route('admin.collection.index', ['wishlist' => 1]))->assertOk()->assertSee('Dream Film');
        $this->get(route('admin.collection.index'))->assertOk()->assertDontSee('Dream Film');
        $this->get(route('library.home'))->assertDontSee('Dream Film');
        $this->get(route('library.wishlist'))->assertOk()->assertSee('Dream Film');
        $this->get(route('admin.collection.show', $item))->assertOk();
        $this->get(route('admin.collection.edit', $item))->assertOk();

        $this->patch(route('admin.collection.acquire', $item))->assertRedirect(route('admin.collection.edit', $item));
        $this->assertSame(0, Item::wishlist()->count());
        $this->get(route('library.home'))->assertSee('Dream Film');
    }

    public function test_visitors_only_see_the_wishlist_when_it_is_shared(): void
    {
        $item = Item::factory()->film()->wanted()->create(['title' => 'Dream Film']);

        $this->get(route('library.wishlist'))->assertNotFound();
        $this->get(route('library.items.show', $item))->assertNotFound();
        $this->get(route('library.home'))->assertDontSee(route('library.wishlist'));

        app(LibrarySettings::class)->setWishlistPublic(true);

        $this->get(route('library.wishlist'))->assertOk()->assertSee('Dream Film');
        $this->get(route('library.items.show', $item))->assertOk();
    }

    public function test_an_exported_collection_can_be_imported_again_without_loss_or_duplicates(): void
    {
        Item::factory()->film()->create(['title' => "=L'été; \"Amélie\"", 'personal_notes' => "One\nTwo, three", 'genres' => ['Drama', 'Comedy'], 'physical_format' => 'blu_ray', 'barcode' => '0883929000128', 'cover_path' => null, 'external_tmdb_id' => 42, 'external_igdb_id' => null]);
        Item::factory()->boardGame()->wanted()->create(['title' => 'Wished game', 'physical_format' => 'box', 'cover_path' => null, 'external_tmdb_id' => 42, 'external_igdb_id' => null]);
        Item::factory()->videoGame()->create(['title' => 'No format', 'physical_format' => null, 'cover_path' => null, 'external_tmdb_id' => 42, 'external_igdb_id' => null]);

        foreach (['en', 'fr'] as $locale) {
            User::query()->first()->forceFill(['preferred_locale' => $locale])->save();
            $csv = $this->admin()->get(route('admin.data.export'))->assertOk()->streamedContent();
            $this->assertStringContainsString("'=L'été", $csv);

            $this->import($csv)->assertSessionHas('status', __('admin.data.import.done', ['created' => 0, 'skipped' => 3, 'failed' => 0], $locale));

            $before = Item::withWishlist()->orderBy('title')->get()->map->only(['title', 'type', 'status', 'personal_notes', 'genres', 'barcode', 'physical_format'])->all();
            Item::withWishlist()->delete();
            $this->import($csv)->assertSessionHas('import_errors', []);
            $this->assertEquals($before, Item::withWishlist()->orderBy('title')->get()->map->only(['title', 'type', 'status', 'personal_notes', 'genres', 'barcode', 'physical_format'])->all());
        }
    }

    public function test_import_accepts_french_labels_and_old_excel_files_and_reports_bad_lines(): void
    {
        $csv = "Type;Titre;Format physique;Date d’acquisition;Code-barres\r\nFilm;L'été;Blu-ray;24/12/2025;\r\nJeu vidéo;Zelda;;;\r\nFilm;;DVD;;\r\nFilm;Arrondi;DVD;;8,83929E+11\r\n";

        $this->import(mb_convert_encoding($csv, 'Windows-1252', 'UTF-8'))
            ->assertSessionHas('status', __('admin.data.import.done', ['created' => 2, 'skipped' => 0, 'failed' => 2]));

        $this->assertCount(2, session('import_errors'));
        $this->assertStringStartsWith('Line 4:', session('import_errors')[0]);
        $film = Item::query()->where('title', "L'été")->sole();
        $this->assertSame('blu_ray', $film->physical_format);
        $this->assertSame('2025-12-24', $film->acquired_at->toDateString());
        $this->assertNull(Item::query()->where('title', 'Zelda')->sole()->physical_format);
    }

    public function test_import_refuses_a_file_without_the_needed_columns(): void
    {
        $this->import("name,price\nA,1\n")->assertSessionHas('settings_error', __('admin.data.import.missing_columns'));
        $this->assertSame(0, Item::withWishlist()->count());
    }

    public function test_a_backup_brings_back_items_loans_settings_and_covers(): void
    {
        $item = Item::factory()->film()->create(['title' => 'Kept', 'cover_path' => 'covers/kept.jpg']);
        Item::factory()->film()->wanted()->create(['title' => 'Wished']);
        ItemLoan::factory()->active()->for($item)->create(['borrower_name' => 'Zoé']);
        app(LibrarySettings::class)->setLibraryName('My shelves');
        app(ExternalServiceSettings::class)->set('tmdb', 'api_key', 'saved-key', true);
        File::ensureDirectoryExists($this->appRoot.'/storage/app/public/covers');
        File::put($this->appRoot.'/storage/app/public/covers/kept.jpg', 'picture');

        $this->admin()->post(route('admin.data.backups.store'))->assertSessionHas('status', __('admin.data.backups.created'));
        $backup = app(BackupService::class)->all()[0];

        Item::withWishlist()->delete();
        Item::factory()->film()->create(['title' => 'Added later']);
        app(LibrarySettings::class)->setLibraryName('Changed');
        $user = User::query()->sole()->only(['id', 'password']);

        $this->post(route('admin.data.backups.restore', $backup['filename']), ['data_password' => 'wrong'])->assertSessionHasErrorsIn('data', 'data_password');
        $this->assertSame('Added later', Item::query()->sole()->title);

        $this->post(route('admin.data.backups.restore', $backup['filename']), ['data_password' => self::PASSWORD])->assertSessionHas('status');

        $this->assertSame('Kept', Item::query()->sole()->title);
        $this->assertSame('Wished', Item::wishlist()->sole()->title);
        $this->assertSame('Zoé', Item::query()->sole()->itemLoans()->sole()->borrower_name);
        $this->assertSame('My shelves', app(LibrarySettings::class)->libraryName());
        $this->assertSame('saved-key', app(ExternalServiceSettings::class)->getSecret('tmdb', 'api_key'));
        Storage::disk('public')->assertExists('covers/kept.jpg');
        $this->assertSame($user, User::query()->sole()->only(['id', 'password']));
        $this->assertContains('before_restore', array_column(app(BackupService::class)->all(), 'reason'));
    }

    public function test_an_uploaded_backup_cannot_write_outside_covers_and_drops_unreadable_keys(): void
    {
        $foreignKey = (new \Illuminate\Encryption\Encrypter(str_repeat('k', 32), 'AES-256-CBC'))->encryptString('other');
        $this->upload([
            'database/data.json' => json_encode(['tables' => ['items' => [], 'item_loans' => [], 'external_service_settings' => [
                ['id' => 1, 'service' => 'tmdb', 'key' => 'api_key', 'encrypted_value' => $foreignKey, 'is_secret' => 1],
                ['id' => 2, 'service' => 'library', 'key' => 'name', 'value' => 'From elsewhere', 'is_secret' => 0],
            ]]]),
            'storage/app/public/covers/ok.png' => 'x',
            'storage/app/public/covers/shell.php' => 'x',
            'storage/app/public/../../../evil.png' => 'x',
            '.env' => 'APP_KEY=stolen',
        ])->assertSessionHas('status', fn (string $status): bool => str_contains($status, __('admin.data.restore.secrets')));

        $this->assertSame(['covers/ok.png'], Storage::disk('public')->allFiles());
        $this->assertFileDoesNotExist($this->appRoot.'/.env');
        $this->assertSame('From elsewhere', app(LibrarySettings::class)->libraryName());
        $this->assertNull(app(ExternalServiceSettings::class)->storedSecret('tmdb', 'api_key'));
    }

    public function test_unusable_backups_leave_the_collection_untouched(): void
    {
        Item::factory()->film()->create(['title' => 'Kept']);
        $empty = ['items' => [], 'item_loans' => [], 'external_service_settings' => []];

        $this->upload(['readme.txt' => 'x'])->assertSessionHas('settings_error', __('admin.data.restore.invalid'));
        $this->upload(['database/database.sql' => 'DROP TABLE items;'])->assertSessionHas('settings_error', __('admin.data.restore.too_old'));
        $this->upload(['database/data.json' => json_encode(['tables' => [...$empty, 'items' => [['id' => 1, 'future_column' => 1]]]])])
            ->assertSessionHas('settings_error', __('admin.data.restore.newer'));
        // The second row breaks a rule of the table: the first one must not stay.
        $this->upload(['database/data.json' => json_encode(['tables' => [...$empty, 'items' => [['id' => 1, 'type' => null, 'title' => null, 'status' => null]]]])])
            ->assertSessionHas('settings_error');

        $this->assertSame('Kept', Item::query()->sole()->title);
    }

    public function test_backups_need_a_password_to_leave_the_server_and_their_name_is_checked(): void
    {
        $filename = app(BackupService::class)->create('manual')['filename'];

        $this->post(route('admin.data.backups.download', $filename))->assertRedirect(route('login'));
        $this->admin()->post(route('admin.data.backups.download', $filename))->assertSessionHasErrorsIn('data', 'data_password');
        $this->post(route('admin.data.backups.download', $filename), ['data_password' => self::PASSWORD])->assertOk()->assertDownload($filename);
        $this->post(route('admin.data.backups.delete', 'other.zip'), ['data_password' => self::PASSWORD])->assertNotFound();
        $this->post(route('admin.data.backups.delete', $filename), ['data_password' => self::PASSWORD])->assertRedirect();
        $this->assertSame([], app(BackupService::class)->all());
    }

    public function test_visitors_can_choose_their_language(): void
    {
        User::query()->first()->forceFill(['preferred_locale' => 'fr'])->save();
        $this->get(route('library.home'))->assertSee('lang="fr"', false);

        $cookie = $this->get(route('locale', 'en'))->assertRedirect()->getCookie('shelfvault_locale');
        $this->withCookie('shelfvault_locale', $cookie->getValue())->get(route('library.home'))->assertSee('<html lang="en">', false);
        $this->get('/language/xx')->assertNotFound();
    }

    public function test_the_app_can_be_installed_on_a_phone(): void
    {
        app(LibrarySettings::class)->setLibraryName('Family shelves');
        $this->get(route('pwa.manifest'))->assertOk()->assertJsonPath('name', 'Family shelves')->assertJsonPath('display', 'standalone');
        app(LibrarySettings::class)->setVisibility('private');
        $this->get(route('pwa.manifest'))->assertJsonPath('name', 'ShelfVault');
        $this->get(route('pwa.offline'))->assertOk();
    }

    private function admin(): static
    {
        return $this->actingAs(User::query()->first());
    }

    private function import(string $csv): \Illuminate\Testing\TestResponse
    {
        return $this->admin()->post(route('admin.data.import'), ['csv' => UploadedFile::fake()->createWithContent('items.csv', $csv)]);
    }

    /** @param array<string, string> $files */
    private function upload(array $files): \Illuminate\Testing\TestResponse
    {
        $path = $this->appRoot.'/upload.zip';
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        foreach ($files as $name => $contents) {
            $zip->addFromString($name, $contents);
        }

        $zip->close();

        return $this->admin()->post(route('admin.data.restore'), [
            'archive' => UploadedFile::fake()->createWithContent('backup.zip', File::get($path)),
            'data_password' => self::PASSWORD,
        ]);
    }
}
