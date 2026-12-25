<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        @include('partials.app-head')
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
        <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
        <link rel="icon" href="{{ asset('branding/shelfvault-icon-192.png') }}" type="image/png" sizes="192x192">
        <link rel="icon" href="{{ asset('branding/shelfvault-icon-512.png') }}" type="image/png" sizes="512x512">
        <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

        <title>@yield('title', __('library.meta.title', ['name' => $libraryName]))</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body
        class="library-body library-accent-{{ $accentTheme['key'] ?? 'orange' }} min-h-screen text-white antialiased"
        style="--library-accent: {{ $accentTheme['rgb'] ?? '249 115 22' }}; --library-accent-contrast: {{ $accentTheme['contrastRgb'] ?? '23 13 2' }};"
    >
        <div x-data="{ menuOpen: false, searchOpen: false }" x-on:keydown.escape.window="menuOpen = false; searchOpen = false" class="min-h-screen lg:grid lg:grid-cols-[16.5rem_minmax(0,1fr)]">
            <header class="library-mobile-header sticky top-0 z-40 flex items-center justify-between gap-3 px-4 py-3 lg:hidden">
                <a href="{{ route('library.home') }}" class="flex min-w-0 items-center gap-3">
                    <span class="library-mobile-logo">
                        <img src="{{ asset('branding/shelfvault-icon-192.png') }}" alt="" class="h-7 w-7">
                    </span>
                    <span class="truncate text-sm font-semibold">{{ $libraryName }}</span>
                </a>
                @include('partials.theme-switch')
            </header>

            <div x-cloak x-show="searchOpen" x-transition.opacity.duration.150ms class="library-quick-search lg:hidden">
                <form method="GET" action="{{ route('library.search') }}" class="library-search-form" role="search">
                    <input type="hidden" name="from" value="recent">
                    <label>
                        <span class="sr-only">{{ __('library.search.label') }}</span>
                        <input type="search" name="q" x-ref="quickSearch" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('library.search.placeholder') }}" enterkeyhint="search" maxlength="120">
                    </label>
                    <button type="submit">
                        @include('admin.icon', ['name' => 'search', 'class' => 'h-5 w-5'])
                        <span class="sr-only">{{ __('library.search.submit') }}</span>
                    </button>
                </form>
            </div>

            <aside class="library-sidebar hidden min-h-screen flex-col overflow-hidden px-5 py-6 lg:flex">
                <a href="{{ route('library.home') }}" class="library-brand">
                    <span class="library-logo-mark">
                        <img src="{{ asset('branding/shelfvault-icon-192.png') }}" alt="" class="h-8 w-8">
                    </span>
                    <span class="min-w-0">
                        <span class="block text-xs font-semibold uppercase text-white/46">{{ __('library.brand') }}</span>
                        <span class="mt-1 block truncate text-base font-semibold text-white">{{ $libraryName }}</span>
                    </span>
                </a>

                @include('library.partials.navigation', ['navigation' => $navigation])

                <div class="library-sidebar-footer">
                    @include('partials.theme-switch', ['withLabel' => true])
                    @include('partials.language-switch')
                    <a href="{{ route('login') }}" class="library-admin-link">
                        @include('admin.icon', ['name' => 'auth', 'class' => 'h-4 w-4'])
                        <span>{{ __('library.navigation.admin') }}</span>
                    </a>
                </div>
            </aside>

            <div
                x-cloak
                x-show="menuOpen"
                x-transition.opacity.duration.150ms
                class="fixed inset-0 z-50 bg-black/72 lg:hidden"
                x-on:click.self="menuOpen = false"
            >
                <aside id="library-mobile-menu" class="library-drawer flex h-full w-[min(22rem,86vw)] flex-col px-5 py-5">
                    <div class="flex items-center justify-between gap-3">
                        <a href="{{ route('library.home') }}" class="library-brand">
                            <span class="library-logo-mark">
                                <img src="{{ asset('branding/shelfvault-icon-192.png') }}" alt="" class="h-8 w-8">
                            </span>
                            <span class="min-w-0">
                                <span class="block text-xs font-semibold uppercase text-white/46">{{ __('library.brand') }}</span>
                                <span class="mt-1 block truncate text-base font-semibold text-white">{{ $libraryName }}</span>
                            </span>
                        </a>
                        <button type="button" x-on:click="menuOpen = false" class="library-icon-button">
                            @include('admin.icon', ['name' => 'close', 'class' => 'h-5 w-5'])
                            <span class="sr-only">{{ __('library.navigation.close') }}</span>
                        </button>
                    </div>

                    @include('library.partials.navigation', ['navigation' => $navigation])

                    <div class="library-sidebar-footer">
                        @include('partials.theme-switch', ['withLabel' => true])
                    @include('partials.language-switch')
                    <a href="{{ route('login') }}" class="library-admin-link">
                            @include('admin.icon', ['name' => 'auth', 'class' => 'h-4 w-4'])
                            <span>{{ __('library.navigation.admin') }}</span>
                        </a>
                    </div>
                </aside>
            </div>

            <main class="library-main min-w-0 px-3 pb-10 pt-4 sm:px-6 lg:px-9 lg:py-7">
                <div class="mx-auto max-w-[96rem]">
                    @yield('content')
                    <footer class="library-credits-link"><a href="{{ route('credits') }}">{{ __('library.credits.title') }}</a></footer>
                </div>
            </main>

            @include('library.partials.tab-bar')
        </div>
    </body>
</html>
