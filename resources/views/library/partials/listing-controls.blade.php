@inject('librarySettings', 'App\Services\Library\LibrarySettings')
@php
    $searchReturn = $searchReturn ?? 'recent';
    $sortPrefix = filled($filters['search'] ?? null)
        ? '?q='.urlencode($filters['search']).'&from='.urlencode($searchReturn).'&sort='
        : '?sort=';
@endphp

<div class="library-page-actions">
    <div class="library-listing-controls">
        <form method="GET" action="{{ route('library.search') }}" class="library-search-form">
            <input type="hidden" name="from" value="{{ $searchReturn }}">
            <label>
                <span class="sr-only">{{ __('library.search.label') }}</span>
                <input
                    type="search"
                    name="q"
                    value="{{ $filters['search'] ?? '' }}"
                    placeholder="{{ __('library.search.placeholder') }}"
                    onsearch="if (this.value.trim() === '') this.form.submit()"
                >
            </label>
            <button type="submit">
                @include('admin.icon', ['name' => 'search', 'class' => 'h-4 w-4'])
                <span>{{ __('library.search.submit') }}</span>
            </button>
        </form>
        <div class="library-secondary-controls">
            <label class="library-sort-control">
                <span>{{ __('library.sort.label') }}</span>
                <select aria-label="{{ __('library.sort.label') }}" onchange="window.location.assign(this.value)">
                    <option value="{{ $actionUrl }}{{ $sortPrefix }}recent" @selected($filters['sort'] === 'recent')>{{ __('library.sort.recent') }}</option>
                    <option value="{{ $actionUrl }}{{ $sortPrefix }}title" @selected($filters['sort'] === 'title')>{{ __('library.sort.title') }}</option>
                    <option value="{{ $actionUrl }}{{ $sortPrefix }}year" @selected($filters['sort'] === 'year')>{{ __('library.sort.year') }}</option>
                </select>
            </label>

            <div
                class="library-size"
                x-data="{
                    open: false,
                    size: document.documentElement.dataset.posterDensity || '1',
                    choose(size) {
                        this.size = size;
                        document.documentElement.dataset.posterDensity = size;
                        try { localStorage.setItem('libraryPosterDensity', size); } catch (error) {}
                    }
                }"
                x-on:click.outside="open = false"
                x-on:keydown.escape="open = false; $refs.button.focus()"
            >
                <button
                    type="button"
                    class="library-size-button"
                    x-ref="button"
                    x-on:click="open = ! open"
                    x-bind:aria-expanded="open.toString()"
                    aria-label="{{ __('library.display.size') }}"
                    title="{{ __('library.display.size') }}"
                >
                    @include('admin.icon', ['name' => 'sliders', 'class' => 'h-5 w-5'])
                </button>
                <div class="library-size-panel" x-cloak x-show="open" x-transition.opacity.duration.150ms role="group" aria-label="{{ __('library.display.size') }}">
                    <p>{{ __('library.display.size') }}</p>
                    <div>
                        @foreach (['compact', 'normal', 'large'] as $size)
                            <button type="button" x-on:click="choose('{{ $loop->index }}')" x-bind:aria-pressed="(size === '{{ $loop->index }}').toString()">{{ __('library.display.'.$size) }}</button>
                        @endforeach
                    </div>
                </div>
            </div>

            @if ($librarySettings->shelfViewEnabled())
                <div
                    class="library-view-switch"
                    role="group"
                    aria-label="{{ __('library.view.label') }}"
                    x-data="{
                        view: document.documentElement.dataset.libraryView || 'grid',
                        choose(view) {
                            this.view = view;
                            document.documentElement.dataset.libraryView = view;
                            try { localStorage.setItem('libraryView', view); } catch (error) {}
                        }
                    }"
                >
                    @foreach (['grid', 'shelf'] as $view)
                        <button type="button" x-on:click="choose('{{ $view }}')" x-bind:aria-pressed="(view === '{{ $view }}').toString()">
                            @include('admin.icon', ['name' => $view, 'class' => 'h-5 w-5'])
                            <span>{{ __('library.view.'.$view) }}</span>
                        </button>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>
