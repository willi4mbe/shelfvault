<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8">
        @include('partials.app-head')
        <title>{{ __('library.credits.title') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="library-body antialiased">
        <main class="credits-page">
            <img src="{{ asset('branding/shelfvault-icon-192.png') }}" alt="" class="h-16 w-16">
            <h1>{{ __('library.credits.title') }}</h1>
            <p>{{ __('library.credits.license') }}</p>
            <p><a href="https://github.com/{{ config('shelfvault.updates.repository') }}" rel="noopener">{{ __('library.credits.source') }}</a></p>
            <h2>{{ __('library.credits.data') }}</h2>
            <ul>
                <li><a href="https://www.themoviedb.org" rel="noopener">TMDB</a> {{ __('library.credits.tmdb') }}</li>
                <li><a href="https://boardgamegeek.com" rel="noopener">BoardGameGeek</a> {{ __('library.credits.bgg') }}</li>
                <li><a href="https://www.igdb.com" rel="noopener">IGDB</a> {{ __('library.credits.igdb') }}</li>
                <li><a href="https://translate.google.com" rel="noopener">Google Translate</a> {{ __('library.credits.google') }}</li>
                <li>{{ __('library.credits.barcodes') }}</li>
            </ul>
            <p>{{ __('library.credits.owners') }}</p>
            <a href="{{ route('library.home') }}" class="credits-back">{{ __('library.credits.back') }}</a>
        </main>
    </body>
</html>
