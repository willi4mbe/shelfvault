@inject('librarySettings', 'App\Services\Library\LibrarySettings')
@php($shelfEnabled = $librarySettings->shelfViewEnabled())

{{-- The same items, as a grid of covers or as a row to slide through. html[data-library-view] picks one. --}}
<section @class(['library-poster-grid', 'library-poster-grid-square' => ($type ?? null) === \App\Enums\ItemType::BoardGame, 'library-view-grid' => $shelfEnabled])>
    @foreach ($items as $item)
        <x-library.poster-card :item="$item" :loans-enabled="$loansEnabled" />
    @endforeach
</section>

@if ($shelfEnabled)
    <section
        class="library-view-shelf library-flow"
        x-data="libraryFlow"
        x-on:keydown.left.prevent="goTo(active - 1)"
        x-on:keydown.right.prevent="goTo(active + 1)"
        aria-label="{{ __('library.view.shelf') }}"
    >
        <div class="library-flow-track" x-ref="track" x-on:scroll.passive="queue()" x-on:pointerdown="grab($event)">
            @foreach ($items as $item)
                @php($cover = $item->coverUrl())
                <a
                    href="{{ route('library.items.show', $item) }}"
                    class="library-flow-item"
                    draggable="false"
                    data-title="{{ $item->title }}"
                    data-meta="{{ implode(' · ', array_filter([$item->release_year, __('library.types.'.$item->type->value)])) }}"
                    x-on:click="pick($event, {{ $loop->index }})"
                    x-on:focus="focus($event, {{ $loop->index }})"
                    aria-label="{{ __('library.actions.open_item', ['title' => $item->title]) }}"
                >
                    <span class="library-flow-cover library-flow-cover-{{ $item->type->value }}">
                        @if ($cover)
                            <img src="{{ $cover }}" alt="" decoding="async" draggable="false">
                        @else
                            <strong>{{ $item->title }}</strong>
                        @endif
                    </span>
                </a>
            @endforeach
        </div>

        <div class="library-flow-panel">
            <button type="button" x-on:click="goTo(active - 1)" x-bind:disabled="active <= 0" aria-label="{{ __('library.view.previous') }}">
                <span aria-hidden="true">‹</span>
            </button>
            <div class="library-flow-caption">
                <strong x-text="title"></strong>
                <span x-text="meta"></span>
                <a x-bind:href="href">{{ __('library.view.open') }}</a>
            </div>
            <button type="button" x-on:click="goTo(active + 1)" x-bind:disabled="active >= items.length - 1" aria-label="{{ __('library.view.next') }}">
                <span aria-hidden="true">›</span>
            </button>
        </div>
    </section>
@endif
