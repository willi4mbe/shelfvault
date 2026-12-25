<?php

namespace App\Services\Metadata\Providers;

use App\Services\ExternalServices\ExternalServiceSettings;
use App\Services\Metadata\BarcodeLookupResult;
use App\Services\Metadata\Contracts\BarcodeLookupProvider;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Online services that turn a barcode into a shop title. Off until the admin turns one on, because
 * every scanned barcode is sent to a third party.
 */
abstract class TitleBarcodeLookupProvider implements BarcodeLookupProvider
{
    public function __construct(protected readonly ExternalServiceSettings $settings) {}

    abstract protected function service(): string;

    abstract protected function request(string $barcode): Response;

    abstract protected function title(Response $response): mixed;

    /** @return array<int, int> */
    protected function quotaStatuses(): array
    {
        return [429];
    }

    public function enabled(): bool
    {
        return filter_var($this->settings->get($this->service(), 'enabled', '0'), FILTER_VALIDATE_BOOL);
    }

    public function lookup(string $barcode, ?string $typeHint = null): BarcodeLookupResult
    {
        if (! $this->enabled()) {
            return BarcodeLookupResult::noSource();
        }

        $source = class_basename(static::class);
        $cacheKey = 'shelfvault.'.$this->service().'.'.sha1(trim($barcode));
        $title = Cache::get($cacheKey);

        // Importing a result looks the code up again: do not spend the quota twice, even for unknown codes.
        if (! is_string($title)) {
            try {
                $response = $this->request(trim($barcode));
            } catch (Throwable) {
                return BarcodeLookupResult::error();
            }

            if (in_array($response->status(), $this->quotaStatuses(), true)) {
                return BarcodeLookupResult::quota();
            }

            // Services answer 400 or 404 for codes they do not know or cannot parse.
            if (! $response->successful() && ! in_array($response->status(), [400, 404], true)) {
                return BarcodeLookupResult::error();
            }

            $found = $response->successful() ? $this->title($response) : null;
            $title = is_string($found) ? $this->cleanTitle($found) : '';
            Cache::put($cacheKey, $title, now()->addDay());
        }

        if ($title === '') {
            return BarcodeLookupResult::notFound($barcode, $source);
        }

        // Merchant images are left out on purpose: covers come from the metadata providers.
        return BarcodeLookupResult::found(array_filter([
            'type' => $typeHint,
            'title' => $title,
            'barcode' => trim($barcode),
        ]), $source);
    }

    /**
     * Shop titles carry packaging details ("Alien (Blu-ray + Digital)") that break title searches.
     */
    private function cleanTitle(string $title): string
    {
        $clean = preg_replace('/\s*[\(\[][^\)\]]*[\)\]]/u', '', $title) ?? $title;
        $clean = preg_replace('/\s*[-–:,]?\s*\b(4k|uhd|ultra hd|blu-?ray|dvd)\b.*$/iu', '', $clean) ?? $clean;
        $clean = preg_replace('/\s*[-–:,|]?\s*\b(board game|card game|video game|jeu de soci[ée]t[ée]|jeu de cartes)\b.*$/iu', '', $clean) ?? $clean;
        $clean = preg_replace('/\s*[-–:,|]\s*(sony |microsoft )?(playstation|ps[1-5]|xbox|nintendo|switch|wii|pc)\b.*$/iu', '', $clean) ?? $clean;
        $clean = preg_replace('/^[\s\-–:,|]+|[\s\-–:,|]+$/u', '', $clean) ?? $clean;

        return mb_substr($clean !== '' ? $clean : trim($title), 0, 255);
    }
}
