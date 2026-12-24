<?php

namespace App\Services\Metadata\Providers;

use App\Services\ExternalServices\ExternalServiceSettings;
use App\Services\Metadata\BarcodeLookupResult;
use App\Services\Metadata\Contracts\BarcodeLookupProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Optional lookup through the free UPCitemdb plan. Disabled until the admin turns it on,
 * because every scanned barcode is sent to a third party.
 */
class UpcItemDbBarcodeLookupProvider implements BarcodeLookupProvider
{
    private const ENDPOINT = 'https://api.upcitemdb.com/prod/trial/lookup';

    public function __construct(private readonly ExternalServiceSettings $settings) {}

    public function enabled(): bool
    {
        return filter_var($this->settings->get('upcitemdb', 'enabled', '0'), FILTER_VALIDATE_BOOL);
    }

    public function lookup(string $barcode, ?string $typeHint = null): BarcodeLookupResult
    {
        if (! $this->enabled()) {
            return BarcodeLookupResult::noSource();
        }

        $source = class_basename(self::class);
        $cacheKey = 'shelfvault.upcitemdb.'.sha1(trim($barcode));
        $cachedTitle = Cache::get($cacheKey);

        // Importing a result looks the code up again: do not spend the daily quota twice.
        if (is_string($cachedTitle)) {
            return $this->found($cachedTitle, $barcode, $typeHint, $source);
        }

        try {
            $response = Http::acceptJson()->timeout(8)->get(self::ENDPOINT, ['upc' => trim($barcode)]);
        } catch (Throwable) {
            return BarcodeLookupResult::error();
        }

        // The API answers 400 or 404 for codes it does not know or cannot parse.
        if (in_array($response->status(), [400, 404], true)) {
            return BarcodeLookupResult::notFound($barcode, $source);
        }

        if (! $response->successful()) {
            return BarcodeLookupResult::error();
        }

        $title = $response->json('items.0.title');
        $title = is_string($title) ? $this->cleanTitle($title) : '';

        if ($title === '') {
            return BarcodeLookupResult::notFound($barcode, $source);
        }

        Cache::put($cacheKey, $title, now()->addDay());

        return $this->found($title, $barcode, $typeHint, $source);
    }

    private function found(string $title, string $barcode, ?string $typeHint, string $source): BarcodeLookupResult
    {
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
        $clean = trim($clean, " \t\n\r\0\x0B-–:,");

        return mb_substr($clean !== '' ? $clean : trim($title), 0, 255);
    }
}
