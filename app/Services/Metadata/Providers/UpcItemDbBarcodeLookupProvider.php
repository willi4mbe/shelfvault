<?php

namespace App\Services\Metadata\Providers;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/** The free UPCitemdb plan: no key, about a hundred lookups a day. */
class UpcItemDbBarcodeLookupProvider extends TitleBarcodeLookupProvider
{
    protected function service(): string
    {
        return 'upcitemdb';
    }

    protected function request(string $barcode): Response
    {
        return Http::acceptJson()->timeout(8)->get('https://api.upcitemdb.com/prod/trial/lookup', ['upc' => $barcode]);
    }

    protected function title(Response $response): mixed
    {
        return $response->json('items.0.title');
    }
}
