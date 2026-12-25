<?php

namespace App\Services\Metadata\Providers;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/** EAN-Search is a paid service that knows more European editions. The admin brings their own token. */
class EanSearchBarcodeLookupProvider extends TitleBarcodeLookupProvider
{
    protected function service(): string
    {
        return 'ean_search';
    }

    public function enabled(): bool
    {
        return parent::enabled() && $this->token() !== '';
    }

    protected function quotaStatuses(): array
    {
        return [402, 429];
    }

    protected function request(string $barcode): Response
    {
        return Http::acceptJson()->timeout(8)->get('https://api.ean-search.org/api', [
            'token' => $this->token(),
            'op' => 'barcode-lookup',
            'format' => 'json',
            strlen($barcode) === 12 ? 'upc' : 'ean' => $barcode,
        ]);
    }

    protected function title(Response $response): mixed
    {
        return $response->json('0.name');
    }

    private function token(): string
    {
        return trim((string) $this->settings->getSecret('ean_search', 'token', config('services.ean_search.token', '')));
    }
}
