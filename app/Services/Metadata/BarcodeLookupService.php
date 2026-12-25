<?php

namespace App\Services\Metadata;

use App\Services\Metadata\Contracts\BarcodeLookupProvider;
use Illuminate\Support\Facades\Storage;
use Throwable;

class BarcodeLookupService
{
    /**
     * @param  array<int, string>  $providerClasses
     */
    public function __construct(
        private readonly array $providerClasses = [],
    ) {
    }

    public function lookup(string $barcode, ?string $typeHint = null): BarcodeLookupResult
    {
        $barcode = trim($barcode);

        if ($barcode === '') {
            return BarcodeLookupResult::invalid(__('admin.collection.lookup.invalid_barcode'));
        }

        $providers = $this->providerClasses !== [] ? $this->providerClasses : config('barcode.providers', []);

        if ($providers === []) {
            return BarcodeLookupResult::noSource();
        }

        $lastNotFound = null;

        foreach ($providers as $providerClass) {
            if (! is_string($providerClass) || ! class_exists($providerClass)) {
                continue;
            }

            $provider = app($providerClass);

            if (! $provider instanceof BarcodeLookupProvider) {
                continue;
            }

            $result = $provider->lookup($barcode, $typeHint);

            if ($result->status === 'found') {
                return $this->hydrateCover($result, $barcode, $providerClass);
            }

            if ($result->status === 'no_source') {
                $lastNotFound = $result;
                continue;
            }

            if ($result->status === 'invalid') {
                return $result;
            }

            $lastNotFound = $result;
        }

        return $lastNotFound ?? BarcodeLookupResult::notFound($barcode);
    }

    private function hydrateCover(BarcodeLookupResult $result, string $barcode, string $providerClass): BarcodeLookupResult
    {
        $data = $result->data;

        if (! empty($data['cover_path'])) {
            if (empty($data['cover_url'])) {
                $data['cover_url'] = Storage::disk('public')->url($data['cover_path']);
            }

            return new BarcodeLookupResult(
                $result->status,
                $result->message,
                $data,
                $result->source ?? class_basename($providerClass),
                $result->statusCode,
            );
        }

        if (empty($data['cover_url']) || ! is_string($data['cover_url'])) {
            return new BarcodeLookupResult(
                $result->status,
                $result->message,
                $data,
                $result->source ?? class_basename($providerClass),
                $result->statusCode,
            );
        }

        try {
            $path = app(CoverStore::class)->import($data['cover_url'], 'lookup', $barcode);

            if ($path !== null) {
                $data['cover_path'] = $path;
                $data['cover_url'] = Storage::disk('public')->url($path);
            } else {
                unset($data['cover_url']);
            }
        } catch (Throwable) {
            // Ignore remote cover import failures. Metadata lookup still succeeds.
            unset($data['cover_url']);
        }

        return new BarcodeLookupResult(
            $result->status,
            $result->message,
            $data,
            $result->source ?? class_basename($providerClass),
            $result->statusCode,
        );
    }
}
