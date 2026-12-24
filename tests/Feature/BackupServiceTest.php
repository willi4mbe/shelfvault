<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\ItemLoan;
use App\Services\Backups\BackupService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use ZipArchive;

/**
 * Runs against a disposable MySQL/MariaDB database, because the dump is specific to it.
 * Set the SHELFVAULT_TEST_MYSQL_* variables to enable it. Every table in that database is dropped.
 */
class BackupServiceTest extends TestCase
{
    private string $appRoot;

    protected function setUp(): void
    {
        parent::setUp();

        $database = (string) env('SHELFVAULT_TEST_MYSQL_DATABASE', '');

        if ($database === '') {
            $this->markTestSkipped('SHELFVAULT_TEST_MYSQL_DATABASE is not set.');
        }

        if (! str_ends_with($database, '_test')) {
            $this->fail('The disposable database name must end with _test.');
        }

        $this->appRoot = storage_path('framework/testing/backup-app');
        File::deleteDirectory($this->appRoot);
        File::ensureDirectoryExists($this->appRoot);

        config([
            'database.default' => 'mysql',
            'database.connections.mysql.host' => env('SHELFVAULT_TEST_MYSQL_HOST', '127.0.0.1'),
            'database.connections.mysql.port' => env('SHELFVAULT_TEST_MYSQL_PORT', '3306'),
            'database.connections.mysql.database' => $database,
            'database.connections.mysql.username' => env('SHELFVAULT_TEST_MYSQL_USERNAME', 'root'),
            'database.connections.mysql.password' => env('SHELFVAULT_TEST_MYSQL_PASSWORD', ''),
            'shelfvault.updates.app_root' => $this->appRoot,
        ]);
        DB::purge('mysql');
        $this->artisan('migrate:fresh', ['--database' => 'mysql', '--force' => true])->assertExitCode(0);
    }

    protected function tearDown(): void
    {
        if (isset($this->appRoot)) {
            File::deleteDirectory($this->appRoot);
        }

        parent::tearDown();
    }

    public function test_mysql_backup_restores_into_an_empty_database(): void
    {
        $item = Item::factory()->film()->create([
            'title' => "L'été; \"Amélie\" \\ 🎬",
            'personal_notes' => "Line one\nLine two;",
        ]);
        ItemLoan::factory()->active()->for($item)->create(['borrower_name' => 'Zoé']);
        $migrations = DB::table('migrations')->count();

        $backup = app(BackupService::class)->create('test');

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($backup['path']));
        $sql = (string) $zip->getFromName('database/database.sql');
        $zip->close();

        Schema::dropAllTables();
        $this->assertFalse(Schema::hasTable('items'));

        DB::unprepared($sql);
        DB::purge('mysql');

        $restored = Item::query()->sole();
        $this->assertSame($item->title, $restored->title);
        $this->assertSame($item->personal_notes, $restored->personal_notes);
        $this->assertSame($item->genres, $restored->genres);
        $this->assertSame('Zoé', $restored->itemLoans()->sole()->borrower_name);
        $this->assertSame($migrations, DB::table('migrations')->count());

        $restored->delete();
        $this->assertSame(0, ItemLoan::query()->count(), 'Foreign keys must be restored.');
    }
}
