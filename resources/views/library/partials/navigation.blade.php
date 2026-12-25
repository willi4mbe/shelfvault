<nav class="mt-8 min-h-0 flex-1 space-y-7 overflow-y-auto pr-1" aria-label="{{ __('library.navigation.label') }}">
    <div class="space-y-2">
@foreach ($navigation as $item)
        @php($icon = match ($item['key']) {
            'home' => 'home',
            'favorites' => 'heart',
            'film' => 'films',
            'tv_series' => 'tv_series',
            'video_game' => 'video_games',
            'board_game' => 'board_games',
            'loans' => 'loans',
            'wishlist' => 'recent_additions',
            default => 'collection',
        })

            <a
                href="{{ $item['href'] }}"
                @class([
                    'library-nav-link',
                    'library-nav-link-active' => $item['active'],
                ])
                @if($item['active']) aria-current="page" @endif
            >
                <span class="library-nav-link-label">
                    @include('admin.icon', ['name' => $icon, 'class' => 'h-4 w-4'])
                    <span>{{ __('library.navigation.'.$item['key']) }}</span>
                </span>
            </a>
    @endforeach
    </div>
</nav>
