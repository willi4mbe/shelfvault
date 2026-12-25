@php($current = request()->route()?->getName())
<nav class="library-tab-bar lg:hidden" aria-label="{{ __('library.navigation.shortcuts') }}">
    <a href="{{ route('library.home') }}" @class(['is-active' => $current === 'library.home']) @if ($current === 'library.home') aria-current="page" @endif>
        @include('admin.icon', ['name' => 'home', 'class' => 'h-6 w-6'])
        <span>{{ __('library.navigation.home') }}</span>
    </a>
    <a href="{{ route('library.recent') }}" @class(['is-active' => in_array($current, ['library.recent', 'library.type', 'library.items.show'], true)]) @if ($current === 'library.recent') aria-current="page" @endif>
        @include('admin.icon', ['name' => 'collection', 'class' => 'h-6 w-6'])
        <span>{{ __('library.navigation.collection') }}</span>
    </a>
    <button type="button" x-on:click="searchOpen = ! searchOpen; menuOpen = false; if (searchOpen) $nextTick(() => $refs.quickSearch.focus())" x-bind:aria-expanded="searchOpen.toString()" @class(['is-active' => $current === 'library.search'])>
        @include('admin.icon', ['name' => 'search', 'class' => 'h-6 w-6'])
        <span>{{ __('library.search.submit') }}</span>
    </button>
    <a href="{{ route('library.favorites') }}" @class(['is-active' => $current === 'library.favorites']) @if ($current === 'library.favorites') aria-current="page" @endif>
        @include('admin.icon', ['name' => 'heart', 'class' => 'h-6 w-6'])
        <span>{{ __('library.navigation.favorites') }}</span>
    </a>
    <button type="button" x-on:click="menuOpen = true; searchOpen = false" aria-controls="library-mobile-menu" x-bind:aria-expanded="menuOpen.toString()">
        @include('admin.icon', ['name' => 'menu', 'class' => 'h-6 w-6'])
        <span>{{ __('library.navigation.menu') }}</span>
    </button>
</nav>
