{{-- The same items, drawn as covers or as cases on shelves. html[data-library-view] picks one. --}}
<section class="library-poster-grid library-view-grid">
    @foreach ($items as $item)
        <x-library.poster-card :item="$item" :loans-enabled="$loansEnabled" />
    @endforeach
</section>

<section class="library-view-shelf" x-data="libraryShelf" x-on:keydown.escape="close()" aria-label="{{ __('library.view.shelf') }}">
    <p class="library-shelf-help">{{ __('library.view.shelf_help') }}</p>
    <div class="library-bookcase">
        @foreach (collect($items instanceof \Illuminate\Contracts\Pagination\Paginator ? $items->items() : $items)->chunk(12) as $plank)
            <div class="library-plank" x-on:pointerdown="grab($event)">
                @foreach ($plank as $item)
                    @php($cover = $item->coverUrl())
                    <div class="library-case library-case-{{ $item->type->value }}" x-bind:class="{ 'is-open': openId === {{ $item->id }} }">
                        <button
                            type="button"
                            class="library-case-spine"
                            x-on:click="toggle({{ $item->id }}, $el)"
                            x-bind:aria-expanded="(openId === {{ $item->id }}).toString()"
                            aria-label="{{ __('library.view.take_out', ['title' => $item->title]) }}"
                        >
                            @if ($cover)
                                <img src="{{ $cover }}" alt="" loading="lazy" decoding="async" draggable="false">
                            @endif
                            <span>{{ $item->title }}</span>
                        </button>
                        <a
                            href="{{ route('library.items.show', $item) }}"
                            class="library-case-front"
                            draggable="false"
                            tabindex="-1"
                            x-bind:tabindex="openId === {{ $item->id }} ? 0 : -1"
                            x-bind:aria-hidden="(openId !== {{ $item->id }}).toString()"
                            aria-label="{{ __('library.actions.open_item', ['title' => $item->title]) }}"
                        >
                            @if ($cover)
                                <img src="{{ $cover }}" alt="" loading="lazy" decoding="async" draggable="false">
                            @else
                                <strong>{{ $item->title }}</strong>
                            @endif
                            <span>{{ __('library.view.open') }}</span>
                        </a>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
</section>
