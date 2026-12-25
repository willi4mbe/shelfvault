<?php

use App\Services\Metadata\Providers\EanSearchBarcodeLookupProvider;
use App\Services\Metadata\Providers\LocalItemBarcodeLookupProvider;
use App\Services\Metadata\Providers\UpcItemDbBarcodeLookupProvider;

return [
    'providers' => array_values(array_filter(array_map(
        static fn (string $provider): string => trim($provider),
        explode(',', (string) env('SHELFVAULT_BARCODE_PROVIDERS', implode(',', [
            LocalItemBarcodeLookupProvider::class,
            EanSearchBarcodeLookupProvider::class,
            UpcItemDbBarcodeLookupProvider::class,
        ])))
    ))),
];
