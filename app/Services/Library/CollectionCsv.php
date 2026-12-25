<?php

namespace App\Services\Library;

use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Http\Requests\Admin\ItemUpsertRequest;
use App\Models\Item;
use BackedEnum;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class CollectionCsv
{
    public const COLUMNS = [
        'type', 'title', 'original_title', 'release_year', 'end_year', 'barcode', 'physical_format', 'edition', 'region',
        'condition', 'location', 'is_favorite', 'wishlist', 'acquired_at', 'description', 'personal_notes',
        'runtime_minutes', 'director', 'cast_members', 'genres', 'studio', 'age_rating', 'season_count', 'episode_count',
        'showrunner', 'network', 'platform', 'developer', 'publisher', 'modes', 'min_players', 'max_players',
        'play_time_minutes', 'designer', 'external_tmdb_id', 'external_igdb_id',
    ];

    private const MAX_ROWS = 10000;

    private const MAX_REPORTED_ERRORS = 20;

    /**
     * @param  resource  $stream
     */
    public function export($stream, string $delimiter): void
    {
        // The byte order mark makes Excel read accents correctly.
        fwrite($stream, "\u{FEFF}");
        fputcsv($stream, self::COLUMNS, $delimiter, '"', '');

        foreach (Item::withWishlist()->orderBy('id')->lazy(200) as $item) {
            fputcsv($stream, array_map(fn (string $column): string => $this->exportValue($item, $column), self::COLUMNS), $delimiter, '"', '');
        }
    }

    /**
     * Adds the rows that are valid and not already present. Sending the same file twice changes nothing.
     *
     * @return array{created: int, skipped: int, failed: int, errors: array<int, string>}
     */
    public function import(string $path): array
    {
        $rows = $this->read($path);
        $report = ['created' => 0, 'skipped' => 0, 'failed' => 0, 'errors' => []];
        $existing = [];

        foreach (Item::withWishlist()->select(['id', 'type', 'title', 'release_year', 'barcode', 'physical_format', 'edition', 'status'])->lazy(500) as $item) {
            $key = $this->identity($item);
            $existing[$key] = ($existing[$key] ?? 0) + 1;
        }

        DB::transaction(function () use ($rows, &$report, &$existing): void {
            foreach ($rows as $line => $row) {
                try {
                    $item = new Item($this->validated($row));
                } catch (ValidationException $exception) {
                    $report['failed']++;

                    if (count($report['errors']) < self::MAX_REPORTED_ERRORS) {
                        $report['errors'][] = __('admin.data.import.line', ['line' => $line, 'message' => collect($exception->errors())->flatten()->first()]);
                    }

                    continue;
                }

                $key = $this->identity($item);

                if (($existing[$key] ?? 0) > 0) {
                    $existing[$key]--;
                    $report['skipped']++;

                    continue;
                }

                $item->save();
                $report['created']++;
            }
        });

        return $report;
    }

    private function exportValue(Item $item, string $column): string
    {
        $value = match ($column) {
            'wishlist' => $item->status === ItemStatus::Wanted ? 1 : 0,
            'is_favorite' => $item->is_favorite ? 1 : 0,
            default => $item->getAttribute($column),
        };

        $text = match (true) {
            $value instanceof BackedEnum => (string) $value->value,
            $value instanceof CarbonInterface => $value->toDateString(),
            is_array($value) => implode(', ', $value),
            default => (string) $value,
        };

        // A cell that starts like a formula would be run by a spreadsheet.
        return preg_match('/^[=+\-@\t\r]/', $text) === 1 ? "'".$text : $text;
    }

    /**
     * @return array<int, array<string, string>> rows by line number
     */
    private function read(string $path): array
    {
        $content = (string) file_get_contents($path);

        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }

        $content = preg_replace('/^\x{FEFF}/u', '', $content) ?? $content;
        $firstLine = strtok($content, "\r\n") ?: '';
        $delimiter = collect([';', ',', "\t"])->sortByDesc(fn (string $candidate): int => substr_count($firstLine, $candidate))->first();

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $content);
        rewind($stream);

        $columns = array_map($this->columnName(...), fgetcsv($stream, null, $delimiter, '"', '') ?: []);

        if (! in_array('title', $columns, true) || ! in_array('type', $columns, true)) {
            throw new RuntimeException(__('admin.data.import.missing_columns'));
        }

        $rows = [];

        for ($line = 2; ($cells = fgetcsv($stream, null, $delimiter, '"', '')) !== false; $line++) {
            if (trim(implode('', $cells)) === '') {
                continue;
            }

            if (count($rows) >= self::MAX_ROWS) {
                throw new RuntimeException(__('admin.data.import.too_many', ['max' => self::MAX_ROWS]));
            }

            $row = [];

            foreach ($columns as $index => $column) {
                if ($column !== null) {
                    $row[$column] = trim(preg_replace("/^'(?=[=+\-@\t\r])/", '', $cells[$index] ?? '') ?? '');
                }
            }

            $rows[$line] = $row;
        }

        fclose($stream);

        return $rows;
    }

    /** Accepts the column keys and their labels in every language of the app. */
    private function columnName(?string $header): ?string
    {
        static $names = null;

        if ($names === null) {
            $names = [];

            foreach (self::COLUMNS as $column) {
                $names[$this->normalize($column)] = $column;

                foreach (array_keys(config('shelfvault.locales')) as $locale) {
                    $names[$this->normalize(__($column === 'wishlist' ? 'admin.data.wishlist' : 'admin.collection.fields.'.$column, [], $locale))] ??= $column;
                }
            }
        }

        return $names[$this->normalize((string) $header)] ?? null;
    }

    /**
     * @param  array<string, string>  $row
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function validated(array $row): array
    {
        if (preg_match('/^\d[.,]\d+E\+\d+$/i', $row['barcode'] ?? '') === 1) {
            throw ValidationException::withMessages(['barcode' => __('admin.data.import.rounded_barcode')]);
        }

        $type = $row['type'] = $this->choice($row['type'] ?? '', 'admin.collection.types');
        $format = $this->choice($row['physical_format'] ?? '', 'admin.collection.formats.'.$type);
        $format = $format === 'four_k_uhd' ? '4k_uhd' : $format;
        $row['condition'] = $this->choice($row['condition'] ?? '', 'admin.collection.conditions');
        $row['is_favorite'] = $this->boolean($row['is_favorite'] ?? '') ? '1' : '0';

        if (preg_match('#^(\d{1,2})[/.](\d{1,2})[/.](\d{4})$#', $row['acquired_at'] ?? '', $date) === 1) {
            $row['acquired_at'] = sprintf('%04d-%02d-%02d', $date[3], $date[2], $date[1]);
        }

        // Many exported lists have no format: keep the item and leave the format empty.
        $row['physical_format'] = $format !== '' ? $format : ($type === ItemType::BoardGame->value ? 'box' : 'digital_copy');

        if ($format === '') {
            $row['condition'] = '';
        }

        $request = ItemUpsertRequest::create('/', 'POST', array_filter($row, static fn (string $value): bool => $value !== ''));
        $request->setContainer(app())->setRedirector(app('redirect'))->validateResolved();

        return [
            ...$request->normalizedData(),
            'physical_format' => $format !== '' ? $format : null,
            'cover_path' => null,
            'status' => ($this->boolean($row['wishlist'] ?? '') ? ItemStatus::Wanted : ItemStatus::Owned)->value,
        ];
    }

    private function choice(string $value, string $translationKey): string
    {
        $wanted = $this->normalize($value);

        foreach (array_keys(config('shelfvault.locales')) as $locale) {
            $labels = __($translationKey, [], $locale);

            foreach (is_array($labels) ? $labels : [] as $key => $label) {
                if ($wanted !== '' && ($wanted === $this->normalize((string) $key) || (is_string($label) && $wanted === $this->normalize($label)))) {
                    return (string) $key;
                }
            }
        }

        return $value;
    }

    private function boolean(string $value): bool
    {
        return in_array($this->normalize($value), ['1', 'true', 'yes', 'oui', 'vrai', 'x'], true);
    }

    private function normalize(string $value): string
    {
        return Str::slug($value, '');
    }

    private function identity(Item $item): string
    {
        return implode('|', [
            $item->type?->value,
            Str::lower($item->title),
            $item->release_year,
            $item->barcode,
            $item->physical_format,
            Str::lower((string) $item->edition),
            $item->status === ItemStatus::Wanted ? 'wanted' : 'owned',
        ]);
    }
}
