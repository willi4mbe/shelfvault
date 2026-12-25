<?php

namespace App\Services\Backups;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Carbon;
use RuntimeException;
use ZipArchive;

class BackupService
{
    public const DATA_FILE = 'database/data.json';

    /** Parents first, so foreign keys are respected on insert. */
    public const RESTORABLE_TABLES = ['items', 'item_loans', 'external_service_settings'];

    private const FILENAME_PATTERN = '/^shelfvault-backup-(\d{8}-\d{6})-([a-z0-9-]+)\.zip$/';

    /** Temporary data that must not survive a restore. */
    private const STRUCTURE_ONLY_TABLES = ['cache', 'cache_locks', 'sessions'];

    /**
     * @return array{path: string, filename: string, size: int}
     */
    public function create(string $reason = 'manual'): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('The PHP zip extension is required to create backups.');
        }

        $directory = $this->backupDirectory();
        File::ensureDirectoryExists($directory);

        $filename = 'shelfvault-backup-'.now()->format('Ymd-His').'-'.$this->slug($reason).'.zip';
        $path = $directory.'/'.$filename;

        $zip = new ZipArchive();

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create backup archive.');
        }

        $this->addFileIfExists($zip, $this->appRoot().'/.env', '.env');
        $this->addFileIfExists($zip, $this->appRoot().'/storage/app/shelfvault/installed.lock', 'installed.lock');
        $this->addDatabaseDump($zip);
        $zip->addFromString(self::DATA_FILE, $this->buildRestorableData());
        $this->addDirectoryIfExists($zip, $this->appRoot().'/storage/app/public', 'storage/app/public');

        if (! $zip->close()) {
            throw new RuntimeException('Could not write the backup archive.');
        }

        return [
            'path' => $path,
            'filename' => $filename,
            'size' => is_file($path) ? filesize($path) : 0,
        ];
    }

    public function backupDirectory(): string
    {
        return $this->appRoot().'/storage/app/shelfvault/backups';
    }

    /**
     * @return array<int, array{filename: string, size: int, created_at: Carbon, reason: string}>
     */
    public function all(): array
    {
        $backups = [];

        foreach (glob($this->backupDirectory().'/*.zip') ?: [] as $path) {
            if (preg_match(self::FILENAME_PATTERN, basename($path), $match) === 1) {
                $backups[] = [
                    'filename' => basename($path),
                    'size' => (int) filesize($path),
                    'created_at' => Carbon::createFromFormat('Ymd-His', $match[1]),
                    'reason' => match (true) {
                        $match[2] === 'manual' => 'manual',
                        $match[2] === 'before-restore' => 'before_restore',
                        default => 'before_update',
                    },
                ];
            }
        }

        return array_reverse($backups);
    }

    public function path(string $filename): ?string
    {
        $path = $this->backupDirectory().'/'.$filename;

        return preg_match(self::FILENAME_PATTERN, $filename) === 1 && is_file($path) ? $path : null;
    }

    /** Plain rows that any database can take back, whichever one they came from. */
    private function buildRestorableData(): string
    {
        $tables = [];

        foreach (self::RESTORABLE_TABLES as $table) {
            $tables[$table] = DB::getSchemaBuilder()->hasTable($table) ? DB::table($table)->orderBy('id')->get()->all() : [];
        }

        return json_encode(
            ['version' => config('shelfvault.version'), 'created_at' => now()->toIso8601String(), 'tables' => $tables],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE,
        );
    }

    private function appRoot(): string
    {
        return rtrim((string) config('shelfvault.updates.app_root', base_path()), '/');
    }

    private function addDatabaseDump(ZipArchive $zip): void
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();

        if ($driver === 'sqlite') {
            $database = (string) config('database.connections.sqlite.database');

            if ($database !== ':memory:' && is_file($database)) {
                $this->addFileIfExists($zip, $database, 'database/database.sqlite');

                return;
            }
        }

        $zip->addFromString('database/database.sql', $this->buildPortableSqlDump());
    }

    private function buildPortableSqlDump(): string
    {
        $connection = DB::connection();
        $schema = $connection->getSchemaBuilder();
        $grammar = $connection->getQueryGrammar();
        $isMysql = in_array($connection->getDriverName(), ['mysql', 'mariadb'], true);
        $lines = [
            '-- ShelfVault portable SQL backup',
            '-- Generated at '.now()->toIso8601String(),
            '',
        ];

        if ($isMysql) {
            $lines[] = 'SET NAMES utf8mb4;';
            $lines[] = 'SET FOREIGN_KEY_CHECKS=0;';
            $lines[] = '';
        }

        // Only this database: a shared MySQL user can often see other schemas too.
        foreach ($schema->getTableListing($schema->getCurrentSchemaName(), false) as $table) {
            $wrappedTable = $grammar->wrapTable($table);

            if ($isMysql) {
                $definition = array_values((array) $connection->selectOne('SHOW CREATE TABLE '.$wrappedTable));
                $lines[] = 'DROP TABLE IF EXISTS '.$wrappedTable.';';
                $lines[] = $definition[1].';';
            }

            if (in_array($table, self::STRUCTURE_ONLY_TABLES, true)) {
                continue;
            }

            foreach ($connection->table($table)->get() as $row) {
                $values = (array) $row;

                if ($values === []) {
                    continue;
                }

                $columns = implode(', ', array_map(fn (string $column): string => $grammar->wrap($column), array_keys($values)));
                $quoted = implode(', ', array_map(fn (mixed $value): string => $this->quoteSqlValue($value), array_values($values)));

                $lines[] = 'INSERT INTO '.$wrappedTable.' ('.$columns.') VALUES ('.$quoted.');';
            }
        }

        if ($isMysql) {
            $lines[] = '';
            $lines[] = 'SET FOREIGN_KEY_CHECKS=1;';
        }

        $lines[] = '';

        return implode("\n", $lines);
    }

    private function quoteSqlValue(mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return DB::connection()->getPdo()->quote((string) $value);
    }

    private function addDirectoryIfExists(ZipArchive $zip, string $sourceDirectory, string $zipDirectory): void
    {
        if (! is_dir($sourceDirectory)) {
            return;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($sourceDirectory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST,
        );

        foreach ($iterator as $fileInfo) {
            $source = $fileInfo->getPathname();
            $relative = str_replace('\\', '/', substr($source, strlen($sourceDirectory) + 1));
            $target = trim($zipDirectory, '/').'/'.$relative;

            if ($fileInfo->isDir()) {
                $zip->addEmptyDir(rtrim($target, '/').'/');
            } elseif ($fileInfo->isFile()) {
                $zip->addFile($source, $target);
            }
        }
    }

    private function addFileIfExists(ZipArchive $zip, string $source, string $target): void
    {
        if (is_file($source)) {
            $zip->addFile($source, $target);
        }
    }

    private function slug(string $value): string
    {
        $slug = preg_replace('/[^a-z0-9-]+/i', '-', strtolower($value)) ?: 'backup';

        return trim($slug, '-') ?: 'backup';
    }
}
