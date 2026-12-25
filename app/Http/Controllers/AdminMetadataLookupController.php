<?php

namespace App\Http\Controllers;

use App\Enums\ItemType;
use App\Services\Installer\InstallationState;
use App\Services\Metadata\BarcodeLookupService;
use App\Services\Metadata\BoardGameGeekSearchService;
use App\Services\Metadata\IgdbVideoGameSearchService;
use App\Services\Metadata\MetadataLookupResult;
use App\Services\Metadata\TmdbMovieSearchService;
use App\Services\Metadata\Providers\LocalItemBarcodeLookupProvider;
use App\Services\Library\LibrarySettings;
use App\Support\Barcode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminMetadataLookupController extends Controller
{
    public function search(
        InstallationState $installationState,
        Request $request,
        BarcodeLookupService $barcodeLookupService,
        BoardGameGeekSearchService $boardGameGeekSearchService,
        IgdbVideoGameSearchService $igdbVideoGameSearchService,
        TmdbMovieSearchService $tmdbMovieSearchService,
    ): JsonResponse {
        $guard = $this->guardAdmin($installationState, __('admin.collection.metadata.tmdb_not_configured'));

        if ($guard !== null) {
            return $guard;
        }

        $validated = $request->validate([
            'mode' => ['required', Rule::in(['title', 'barcode'])],
            'type' => ['nullable', 'string', 'max:32'],
            'title' => ['nullable', 'string', 'max:255'],
            'barcode' => ['nullable', 'string', 'max:128'],
            'release_year' => ['nullable', 'integer', 'between:1800,2100'],
            'page' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        if ($validated['mode'] === 'title') {
            $result = $this->searchByTitle($validated, $tmdbMovieSearchService, $igdbVideoGameSearchService, $boardGameGeekSearchService);
        } else {
            $result = $this->searchByBarcode($validated, $barcodeLookupService, $tmdbMovieSearchService, $igdbVideoGameSearchService, $boardGameGeekSearchService);
        }

        return response()->json($result->toArray(), $result->statusCode);
    }

    public function import(
        InstallationState $installationState,
        Request $request,
        BarcodeLookupService $barcodeLookupService,
        BoardGameGeekSearchService $boardGameGeekSearchService,
        IgdbVideoGameSearchService $igdbVideoGameSearchService,
        TmdbMovieSearchService $tmdbMovieSearchService,
    ): JsonResponse {
        $guard = $this->guardAdmin($installationState, __('admin.collection.metadata.tmdb_not_configured'));

        if ($guard !== null) {
            return $guard;
        }

        $validated = $request->validate([
            'source' => ['required', Rule::in(['tmdb', 'igdb', 'bgg', 'barcode'])],
            'tmdb_id' => ['nullable', 'integer', 'min:1'],
            'igdb_id' => ['nullable', 'integer', 'min:1'],
            'bgg_id' => ['nullable', 'integer', 'min:1'],
            'barcode' => ['nullable', 'string', 'max:128'],
            'type' => ['nullable', 'string', 'max:32'],
        ]);

        $result = match ($validated['source']) {
            'barcode' => $this->importBarcodeResult($validated, $barcodeLookupService),
            'igdb' => $igdbVideoGameSearchService->importGame((int) ($validated['igdb_id'] ?? 0), app()->getLocale()),
            'bgg' => $boardGameGeekSearchService->importGame((int) ($validated['bgg_id'] ?? 0), app()->getLocale()),
            default => $this->importTmdbResult($validated, $tmdbMovieSearchService),
        };

        return response()->json($result->toArray(), $result->statusCode);
    }

    public function tmdbSearch(
        InstallationState $installationState,
        Request $request,
        BarcodeLookupService $barcodeLookupService,
        BoardGameGeekSearchService $boardGameGeekSearchService,
        IgdbVideoGameSearchService $igdbVideoGameSearchService,
        TmdbMovieSearchService $tmdbMovieSearchService,
    ): JsonResponse {
        return $this->search($installationState, $request->merge(['mode' => 'title']), $barcodeLookupService, $boardGameGeekSearchService, $igdbVideoGameSearchService, $tmdbMovieSearchService);
    }

    public function tmdbImport(
        InstallationState $installationState,
        Request $request,
        BarcodeLookupService $barcodeLookupService,
        BoardGameGeekSearchService $boardGameGeekSearchService,
        IgdbVideoGameSearchService $igdbVideoGameSearchService,
        TmdbMovieSearchService $tmdbMovieSearchService,
    ): JsonResponse {
        return $this->import($installationState, $request->merge(['source' => 'tmdb']), $barcodeLookupService, $boardGameGeekSearchService, $igdbVideoGameSearchService, $tmdbMovieSearchService);
    }

    public function barcodeLookup(
        InstallationState $installationState,
        Request $request,
        BarcodeLookupService $barcodeLookupService,
        BoardGameGeekSearchService $boardGameGeekSearchService,
        IgdbVideoGameSearchService $igdbVideoGameSearchService,
        TmdbMovieSearchService $tmdbMovieSearchService,
    ): JsonResponse {
        return $this->search($installationState, $request->merge(['mode' => 'barcode']), $barcodeLookupService, $boardGameGeekSearchService, $igdbVideoGameSearchService, $tmdbMovieSearchService);
    }

    private function guardAdmin(InstallationState $installationState, string $notInstalledMessage): ?JsonResponse
    {
        if (! $installationState->installed()) {
            return response()->json([
                'status' => 'not_installed',
                'message' => $notInstalledMessage,
                'data' => [],
                'source' => null,
            ], 404);
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function searchByTitle(
        array $validated,
        TmdbMovieSearchService $tmdbMovieSearchService,
        IgdbVideoGameSearchService $igdbVideoGameSearchService,
        BoardGameGeekSearchService $boardGameGeekSearchService,
    ): MetadataLookupResult
    {
        $type = (string) ($validated['type'] ?? '');
        $title = trim((string) ($validated['title'] ?? ''));
        $releaseYear = isset($validated['release_year']) ? (int) $validated['release_year'] : null;
        $page = max(1, (int) ($validated['page'] ?? 1));

        if ($type === '') {
            return MetadataLookupResult::invalid(__('admin.collection.lookup.choose_type_before_searching'));
        }

        if (! app(LibrarySettings::class)->isTypeEnabled($type)) {
            return MetadataLookupResult::invalid(__('admin.loans.validation.disabled_type'));
        }

        if ($title === '') {
            return MetadataLookupResult::invalid(__('admin.collection.lookup.enter_title_to_search'));
        }

        return match ($type) {
            ItemType::Film->value => $tmdbMovieSearchService->search($title, $releaseYear, $page),
            ItemType::TvSeries->value => $tmdbMovieSearchService->searchTvSeries($title, $releaseYear, $page),
            ItemType::VideoGame->value => $igdbVideoGameSearchService->search($title, $releaseYear, $page),
            ItemType::BoardGame->value => $boardGameGeekSearchService->search($title, $releaseYear, $page),
            default => MetadataLookupResult::invalid(__('admin.collection.lookup.automatic_search_not_available_for_this_type')),
        };
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function importTmdbResult(array $validated, TmdbMovieSearchService $tmdbMovieSearchService): MetadataLookupResult
    {
        $tmdbId = (int) ($validated['tmdb_id'] ?? 0);
        $type = (string) ($validated['type'] ?? ItemType::Film->value);

        if (! app(LibrarySettings::class)->isTypeEnabled($type)) {
            return MetadataLookupResult::invalid(__('admin.loans.validation.disabled_type'));
        }

        if ($type === ItemType::TvSeries->value) {
            return $tmdbMovieSearchService->importTvSeries($tmdbId);
        }

        return $tmdbMovieSearchService->importMovie($tmdbId);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function searchByBarcode(
        array $validated,
        BarcodeLookupService $barcodeLookupService,
        TmdbMovieSearchService $tmdbMovieSearchService,
        IgdbVideoGameSearchService $igdbVideoGameSearchService,
        BoardGameGeekSearchService $boardGameGeekSearchService,
    ): MetadataLookupResult {
        $barcode = trim((string) ($validated['barcode'] ?? ''));
        $type = trim((string) ($validated['type'] ?? ''));

        if ($type !== '' && ! app(LibrarySettings::class)->isTypeEnabled($type)) {
            return MetadataLookupResult::invalid(__('admin.loans.validation.disabled_type'));
        }

        if ($barcode === '') {
            return MetadataLookupResult::invalid(__('admin.collection.lookup.enter_barcode_to_search'));
        }

        if (! Barcode::isValid($barcode)) {
            return MetadataLookupResult::invalid(__('admin.collection.lookup.enter_valid_barcode'));
        }

        $lookup = $barcodeLookupService->lookup($barcode, $type !== '' ? $type : null);

        if ($lookup->status !== 'found') {
            return $this->translateBarcodeLookupResult($lookup, $barcode);
        }

        $data = $lookup->data;

        $candidate = [
            'query' => $barcode,
            'candidates' => [$this->mapBarcodeCandidate($data)],
        ];

        // Say so before anything else: scanning is also how you check a shop's shelf against your own.
        if ($lookup->source === class_basename(LocalItemBarcodeLookupProvider::class)) {
            return MetadataLookupResult::found($candidate, __('admin.collection.metadata.already_owned', ['title' => $data['title'] ?? $barcode]), 'barcode');
        }

        // Barcode services only know a shop title: use it to find the full details for this type.
        $searchType = $type !== '' ? $type : (string) ($data['type'] ?? '');

        if ($searchType !== '' && filled($data['title'] ?? null)) {
            $details = $this->searchByTitle(
                ['type' => $searchType, 'title' => $data['title'], 'release_year' => $data['release_year'] ?? null],
                $tmdbMovieSearchService,
                $igdbVideoGameSearchService,
                $boardGameGeekSearchService,
            );

            if ($details->status === 'found') {
                return $details;
            }
        }

        return MetadataLookupResult::found($candidate, __('admin.collection.metadata.results_found'), 'barcode');
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function importBarcodeResult(array $validated, BarcodeLookupService $barcodeLookupService): MetadataLookupResult
    {
        $barcode = trim((string) ($validated['barcode'] ?? ''));

        if ($barcode === '') {
            return MetadataLookupResult::invalid(__('admin.collection.lookup.enter_barcode_to_search'));
        }

        if (! Barcode::isValid($barcode)) {
            return MetadataLookupResult::invalid(__('admin.collection.lookup.enter_valid_barcode'));
        }

        $lookup = $barcodeLookupService->lookup($barcode, isset($validated['type']) ? (string) $validated['type'] : null);

        if ($lookup->status !== 'found') {
            return $this->translateBarcodeLookupResult($lookup, $barcode);
        }

        return MetadataLookupResult::found($lookup->data, __('admin.collection.metadata.metadata_imported'), 'barcode');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function mapBarcodeCandidate(array $data): array
    {
        return array_filter([
            'source' => 'barcode',
            'id' => (string) ($data['barcode'] ?? $data['title'] ?? ''),
            'barcode' => $data['barcode'] ?? null,
            'title' => $data['title'] ?? null,
            'original_title' => $data['original_title'] ?? null,
            'release_year' => $data['release_year'] ?? null,
            'overview' => $data['description'] ?? null,
            'poster_path' => $data['cover_path'] ?? null,
            'poster_url' => $data['cover_url'] ?? null,
            'type' => $data['type'] ?? null,
        ], static fn (mixed $value): bool => $value !== null && $value !== '');
    }

    private function translateBarcodeLookupResult(\App\Services\Metadata\BarcodeLookupResult $lookup, string $barcode): MetadataLookupResult
    {
        return match ($lookup->status) {
            'no_source' => MetadataLookupResult::noSource($lookup->message),
            'invalid' => MetadataLookupResult::invalid($lookup->message),
            'not_found' => MetadataLookupResult::notFound($lookup->message, ['barcode' => $barcode], 'barcode'),
            default => MetadataLookupResult::error($lookup->message, $lookup->statusCode),
        };
    }
}
