<?php

namespace App\Http\Controllers;

use App\Enums\ItemCondition;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Http\Requests\Admin\ItemUpsertRequest;
use App\Models\Item;
use App\Services\Installer\InstallationState;
use App\Services\Library\LibrarySettings;
use App\Support\AdminNavigation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;

class AdminCollectionController extends Controller
{
    private const ITEMS_PER_PAGE = 50;

    public function index(
        InstallationState $installationState,
        Request $request,
        AdminNavigation $navigation,
        LibrarySettings $librarySettings,
    ): RedirectResponse|View
    {
        if (! $installationState->installed()) {
            return redirect()->to('/install.php');
        }

        $filters = $this->filters($request, $librarySettings);

        $wishlist = $request->boolean('wishlist');

        $query = ($wishlist ? Item::wishlist() : Item::query())
            ->withExists(['itemLoans as has_active_loan' => fn ($query) => $query->active()]);

        if ($filters['search'] !== null) {
            $search = $filters['search'];

            $query->where(function ($subQuery) use ($search): void {
                $subQuery->where('title', 'like', '%'.$search.'%')
                    ->orWhere('barcode', 'like', '%'.$search.'%');
            });
        }

        if ($filters['type'] !== null) {
            $query->where('type', $filters['type']);
        }

        $items = $query
            ->orderByRaw('LOWER(COALESCE(sort_title, title)) asc')
            ->orderBy('id')
            ->paginate(self::ITEMS_PER_PAGE)
            ->withQueryString();

        return view('admin.collection.index', [
            'navigation' => $navigation->items($request->route()?->getName()),
            'items' => $items,
            'filters' => $filters,
            'wishlist' => $wishlist,
            'typeOptions' => $this->typeOptions($librarySettings),
            'formatLabels' => $this->formatLabels(),
            'conditionLabels' => $this->conditionLabels(),
            'loansEnabled' => $librarySettings->loansEnabled() && ! $wishlist,
        ]);
    }

    public function create(
        InstallationState $installationState,
        Request $request,
        AdminNavigation $navigation,
        LibrarySettings $librarySettings,
    ): RedirectResponse|View
    {
        if (! $installationState->installed()) {
            return redirect()->to('/install.php');
        }

        $type = old('type', '');

        return view('admin.collection.create', [
            'navigation' => $navigation->items($request->route()?->getName()),
            'item' => new Item(),
            'wishlist' => $request->boolean('wishlist'),
            'typeOptions' => $this->typeOptions($librarySettings),
            'conditionOptions' => $this->conditionOptions(),
            'formatOptions' => $this->formatOptions(),
            'selectedType' => $type,
            'backUrl' => route('admin.collection.index'),
            'locationsEnabled' => $librarySettings->locationsEnabled(),
            'locationOptions' => $librarySettings->locations(),
        ]);
    }

    public function show(
        InstallationState $installationState,
        Request $request,
        AdminNavigation $navigation,
        LibrarySettings $librarySettings,
        Item $item,
    ): RedirectResponse|View
    {
        if (! $installationState->installed()) {
            return redirect()->to('/install.php');
        }

        return view('admin.collection.show', [
            'navigation' => $navigation->items($request->route()?->getName()),
            'item' => $item->load(['itemLoans' => fn ($query) => $query->active()]),
            'backUrl' => route('admin.collection.index', $item->isWished() ? ['wishlist' => 1] : []),
            'loansEnabled' => $librarySettings->loansEnabled() && ! $item->isWished(),
            'activeLoan' => $item->itemLoans->first(),
        ]);
    }

    public function store(InstallationState $installationState, ItemUpsertRequest $request): RedirectResponse
    {
        if (! $installationState->installed()) {
            return redirect()->to('/install.php');
        }

        $data = $request->normalizedData();
        $data['status'] = ($request->boolean('wishlist') ? ItemStatus::Wanted : ItemStatus::Owned)->value;
        if ($request->hasFile('cover_image')) {
            $data['cover_path'] = $this->storeCover($request->file('cover_image'));
        } elseif ($request->boolean('remove_cover')) {
            $data['cover_path'] = null;
        }

        $item = Item::query()->create($data);

        return $this->toList($item)
            ->with('status', __('admin.collection.notifications.created', ['title' => $item->title]));
    }

    public function edit(
        InstallationState $installationState,
        Request $request,
        AdminNavigation $navigation,
        LibrarySettings $librarySettings,
        Item $item,
    ): RedirectResponse|View
    {
        if (! $installationState->installed()) {
            return redirect()->to('/install.php');
        }

        $selectedType = old('type', $item->type?->value ?? ItemType::Film->value);

        return view('admin.collection.edit', [
            'navigation' => $navigation->items($request->route()?->getName()),
            'item' => $item,
            'typeOptions' => $this->typeOptions($librarySettings, $item->type?->value),
            'conditionOptions' => $this->conditionOptions(),
            'formatOptions' => $this->formatOptions(),
            'selectedType' => $selectedType,
            'backUrl' => route('admin.collection.index', $item->isWished() ? ['wishlist' => 1] : []),
            'locationsEnabled' => $librarySettings->locationsEnabled(),
            'locationOptions' => $librarySettings->locations(),
        ]);
    }

    public function update(InstallationState $installationState, ItemUpsertRequest $request, Item $item): RedirectResponse
    {
        if (! $installationState->installed()) {
            return redirect()->to('/install.php');
        }

        $originalCoverPath = $item->cover_path;
        $data = $request->normalizedData();

        if ($request->hasFile('cover_image')) {
            $data['cover_path'] = $this->storeCover($request->file('cover_image'));
        } elseif ($request->boolean('remove_cover')) {
            $data['cover_path'] = null;
        } elseif (filled($data['cover_path']) && $data['cover_path'] !== $originalCoverPath) {
            $data['cover_path'] = $data['cover_path'];
        } else {
            $data['cover_path'] = $originalCoverPath;
        }

        $item->fill($data);
        $item->save();

        if ($originalCoverPath !== $item->cover_path) {
            $this->deleteStoredCover($originalCoverPath);
        }

        return $this->toList($item)
            ->with('status', __('admin.collection.notifications.updated', ['title' => $item->title]));
    }

    public function destroy(InstallationState $installationState, Item $item): RedirectResponse
    {
        if (! $installationState->installed()) {
            return redirect()->to('/install.php');
        }

        $title = $item->title;
        $coverPath = $item->cover_path;
        $item->delete();
        $this->deleteStoredCover($coverPath);

        return $this->toList($item)
            ->with('status', __('admin.collection.notifications.deleted', ['title' => $title]));
    }

    /** A wished item was bought: it joins the collection as a new arrival. */
    public function acquire(Item $item): RedirectResponse
    {
        abort_unless($item->isWished(), 404);

        $item->forceFill([
            'status' => ItemStatus::Owned->value,
            'acquired_at' => $item->acquired_at ?? now()->toDateString(),
            'created_at' => now(),
        ])->save();

        return redirect()
            ->route('admin.collection.edit', $item)
            ->with('status', __('admin.wishlist.acquired', ['title' => $item->title]));
    }

    private function toList(Item $item): RedirectResponse
    {
        return redirect()->route('admin.collection.index', $item->isWished() ? ['wishlist' => 1] : []);
    }

    /**
     * @return array{search: ?string, type: ?string}
     */
    private function filters(Request $request, LibrarySettings $librarySettings): array
    {
        $search = trim((string) $request->string('q'));
        $type = $request->string('type')->toString();
        $allowedTypes = $librarySettings->enabledTypeValues();

        return [
            'search' => $search !== '' ? $search : null,
            'type' => in_array($type, $allowedTypes, true) ? $type : null,
        ];
    }

    private function storeCover(?UploadedFile $file): ?string
    {
        if ($file === null) {
            return null;
        }

        return $file->storePublicly('covers', 'public');
    }

    private function deleteStoredCover(?string $coverPath): void
    {
        if ($coverPath === null || filter_var($coverPath, FILTER_VALIDATE_URL)) {
            return;
        }

        if (Item::withWishlist()->where('cover_path', $coverPath)->exists()) {
            return;
        }

        $disk = Storage::disk('public');

        if ($disk->exists($coverPath)) {
            $disk->delete($coverPath);
        }
    }

    /**
     * @return array<string, string>
     */
    private function typeOptions(LibrarySettings $librarySettings, ?string $includeType = null): array
    {
        $options = [
            ItemType::Film->value => __('admin.collection.types.'.ItemType::Film->value),
            ItemType::TvSeries->value => __('admin.collection.types.'.ItemType::TvSeries->value),
            ItemType::VideoGame->value => __('admin.collection.types.'.ItemType::VideoGame->value),
            ItemType::BoardGame->value => __('admin.collection.types.'.ItemType::BoardGame->value),
        ];

        return array_filter(
            $options,
            fn (string $label, string $type): bool => $librarySettings->isTypeEnabled($type) || $includeType === $type,
            ARRAY_FILTER_USE_BOTH,
        );
    }

    /**
     * @return array<string, string>
     */
    private function conditionOptions(): array
    {
        return [
            '' => __('admin.collection.placeholders.none'),
            ItemCondition::New->value => __('admin.collection.conditions.'.ItemCondition::New->value),
            ItemCondition::VeryGood->value => __('admin.collection.conditions.'.ItemCondition::VeryGood->value),
            ItemCondition::Good->value => __('admin.collection.conditions.'.ItemCondition::Good->value),
            ItemCondition::Acceptable->value => __('admin.collection.conditions.'.ItemCondition::Acceptable->value),
            ItemCondition::Damaged->value => __('admin.collection.conditions.'.ItemCondition::Damaged->value),
        ];
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function formatOptions(): array
    {
        return [
            ItemType::Film->value => [
                '' => __('admin.collection.placeholders.none'),
                'dvd' => __('admin.collection.formats.film.dvd'),
                'blu_ray' => __('admin.collection.formats.film.blu_ray'),
                '4k_uhd' => __('admin.collection.formats.film.four_k_uhd'),
                'vhs' => __('admin.collection.formats.film.vhs'),
                'digital_copy' => __('admin.collection.formats.film.digital_copy'),
            ],
            ItemType::TvSeries->value => [
                '' => __('admin.collection.placeholders.none'),
                'dvd' => __('admin.collection.formats.tv_series.dvd'),
                'blu_ray' => __('admin.collection.formats.tv_series.blu_ray'),
                '4k_uhd' => __('admin.collection.formats.tv_series.four_k_uhd'),
                'box_set' => __('admin.collection.formats.tv_series.box_set'),
                'digital_copy' => __('admin.collection.formats.tv_series.digital_copy'),
            ],
            ItemType::VideoGame->value => [
                '' => __('admin.collection.placeholders.none'),
                'cartridge' => __('admin.collection.formats.video_game.cartridge'),
                'disc' => __('admin.collection.formats.video_game.disc'),
                'code_in_box' => __('admin.collection.formats.video_game.code_in_box'),
                'collector_edition' => __('admin.collection.formats.video_game.collector_edition'),
                'digital_copy' => __('admin.collection.formats.video_game.digital_copy'),
            ],
            ItemType::BoardGame->value => [
                '' => __('admin.collection.placeholders.none'),
                'box' => __('admin.collection.formats.board_game.box'),
                'expansion' => __('admin.collection.formats.board_game.expansion'),
                'card_game' => __('admin.collection.formats.board_game.card_game'),
                'accessory' => __('admin.collection.formats.board_game.accessory'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function formatLabels(): array
    {
        return array_merge(
            $this->formatOptions()[ItemType::Film->value],
            $this->formatOptions()[ItemType::TvSeries->value],
            $this->formatOptions()[ItemType::VideoGame->value],
            $this->formatOptions()[ItemType::BoardGame->value],
        );
    }

    /**
     * @return array<string, string>
     */
    private function conditionLabels(): array
    {
        return [
            ItemCondition::New->value => __('admin.collection.conditions.'.ItemCondition::New->value),
            ItemCondition::VeryGood->value => __('admin.collection.conditions.'.ItemCondition::VeryGood->value),
            ItemCondition::Good->value => __('admin.collection.conditions.'.ItemCondition::Good->value),
            ItemCondition::Acceptable->value => __('admin.collection.conditions.'.ItemCondition::Acceptable->value),
            ItemCondition::Damaged->value => __('admin.collection.conditions.'.ItemCondition::Damaged->value),
        ];
    }
}
