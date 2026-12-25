{{-- Self-contained on purpose: errors must display without the database, a session, or built assets. --}}
@php
    $locales = array_keys(config('shelfvault.locales', ['en' => 'English']));
    $locale = request()->hasSession() ? app()->getLocale() : (request()->getPreferredLanguage($locales) ?: 'en');
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="robots" content="noindex">
        <title>{{ __('errors.'.$code.'.title', [], $locale) }}</title>
        <style>
            body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 1.5rem; box-sizing: border-box; background: linear-gradient(180deg, #111217, #050507); color: #fff; font-family: system-ui, sans-serif; text-align: center; }
            img { width: 4rem; height: 4rem; }
            small { display: block; margin-top: 1.2rem; color: rgba(255, 255, 255, .5); font-weight: 700; letter-spacing: .14em; }
            h1 { margin: .5rem 0; font-size: 1.7rem; }
            p { max-width: 25rem; margin: 0 auto 1.4rem; color: rgba(255, 255, 255, .7); line-height: 1.6; }
            a { display: inline-block; padding: .8rem 1.4rem; border-radius: 999px; background: #f97316; color: #170d02; font-weight: 800; text-decoration: none; }
            @media (prefers-color-scheme: light) { body { background: linear-gradient(180deg, #ffffff, #ececef); color: #18181b; } p, small { color: rgba(24, 24, 27, .72); } }
        </style>
    </head>
    <body>
        <main>
            <img src="{{ asset('branding/shelfvault-icon-192.png') }}" alt="">
            <small>{{ $code }}</small>
            <h1>{{ __('errors.'.$code.'.title', [], $locale) }}</h1>
            <p>{{ __('errors.'.$code.'.text', [], $locale) }}</p>
            <a href="{{ url('/') }}">{{ __('errors.home', [], $locale) }}</a>
        </main>
    </body>
</html>
