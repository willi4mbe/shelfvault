<?php

namespace App\Services\Backups;

use App\Services\ExternalServices\ExternalServiceSettings;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use JsonException;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Puts the collection, loans, settings and covers of a backup back in place.
 *
 * Only plain rows and pictures are read: no SQL or PHP from the archive is ever run, and .env and the
 * admin account are left alone, so a restore never locks the owner out.
 */
class RestoreService
{
    private const MAX_FILE_BYTES = 20 * 1024 * 1024;

    private const COVER_PATTERN = '#^storage/app/public/((?:[\w\-. ]+/)*[\w\-. ]+\.(?:jpe?g|png|webp|gif|avif))$#iu';

    public function __construct(
        private readonly BackupService $backups,
        private readonly ExternalServiceSettings $settings,
    ) {}

    /**
     * @return array{items: int, loans: int, covers: int, skipped_secrets: int, safety_backup: string}
     */
    public function restore(string $path): array
    {
        $zip = new ZipArchive();

        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException(__('admin.data.restore.invalid'));
        }

        try {
            $tables = $this->readTables($zip);
            $safetyBackup = $this->backups->create('before-restore')['filename'];
            $skippedSecrets = $this->replaceRows($tables);
            $covers = $this->copyCovers($zip);
        } finally {
            $zip->close();
            $this->settings->flush();
        }

        return [
            'items' => count($tables['items']),
            'loans' => count($tables['item_loans']),
            'covers' => $covers,
            'skipped_secrets' => $skippedSecrets,
            'safety_backup' => $safetyBackup,
        ];
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function readTables(ZipArchive $zip): array
    {
        $json = $zip->getFromName(BackupService::DATA_FILE);

        if ($json === false) {
            throw new RuntimeException(__('admin.data.restore.'.($zip->locateName('database/database.sql') !== false || $zip->locateName('database/database.sqlite') !== false ? 'too_old' : 'invalid')));
        }

        try {
            $data = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new RuntimeException(__('admin.data.restore.invalid'));
        }

        $tables = [];

        foreach (BackupService::RESTORABLE_TABLES as $table) {
            $rows = $data['tables'][$table] ?? null;

            if (! is_array($rows)) {
                throw new RuntimeException(__('admin.data.restore.invalid'));
            }

            $columns = array_flip(Schema::getColumnListing($table));

            foreach ($rows as $row) {
                if (! is_array($row)) {
                    throw new RuntimeException(__('admin.data.restore.invalid'));
                }

                // Dropping unknown columns would lose data silently.
                if (array_diff_key($row, $columns) !== []) {
                    throw new RuntimeException(__('admin.data.restore.newer'));
                }
            }

            $tables[$table] = array_values($rows);
        }

        return $tables;
    }

    /**
     * @param  array<string, array<int, array<string, mixed>>>  $tables
     */
    private function replaceRows(array $tables): int
    {
        // API keys are encrypted with APP_KEY: those from another installation cannot be read here.
        $readable = array_filter($tables['external_service_settings'], fn (array $row): bool => $this->canDecrypt($row['encrypted_value'] ?? null));
        $skipped = count($tables['external_service_settings']) - count($readable);
        $tables['external_service_settings'] = array_values($readable);

        DB::transaction(function () use ($tables): void {
            foreach (array_reverse(BackupService::RESTORABLE_TABLES) as $table) {
                DB::table($table)->delete();
            }

            foreach (BackupService::RESTORABLE_TABLES as $table) {
                foreach (array_chunk($tables[$table], 20) as $rows) {
                    DB::table($table)->insert($rows);
                }

                if (DB::getDriverName() === 'pgsql') {
                    DB::statement("select setval(pg_get_serial_sequence('{$table}', 'id'), coalesce((select max(id) from {$table}), 1))");
                }
            }
        });

        return $skipped;
    }

    private function canDecrypt(mixed $value): bool
    {
        if ($value === null || $value === '') {
            return true;
        }

        try {
            Crypt::decryptString((string) $value);

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function copyCovers(ZipArchive $zip): int
    {
        $disk = Storage::disk('public');
        $copied = 0;

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $entry = $zip->statIndex($index);

            if ($entry === false
                || $entry['size'] > self::MAX_FILE_BYTES
                || str_contains($entry['name'], '..')
                || preg_match(self::COVER_PATTERN, $entry['name'], $match) !== 1) {
                continue;
            }

            $contents = $zip->getFromIndex($index);

            if ($contents !== false && $disk->put($match[1], $contents)) {
                $copied++;
            }
        }

        return $copied;
    }
}
