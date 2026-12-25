<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ __('library.offline.title') }}</title>
        {{-- Inline styles: this page is shown when nothing else can be downloaded. --}}
        <style>
            body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 1.5rem; box-sizing: border-box; background: linear-gradient(180deg, #111217, #050507); color: #fff; font-family: system-ui, sans-serif; text-align: center; }
            p { max-width: 24rem; color: rgba(255, 255, 255, .7); line-height: 1.6; }
            a { display: inline-block; margin-top: .5rem; padding: .8rem 1.4rem; border-radius: 999px; background: #f97316; color: #170d02; font-weight: 800; text-decoration: none; }
            @media (prefers-color-scheme: light) { body { background: linear-gradient(180deg, #ffffff, #ececef); color: #18181b; } p, small { color: rgba(24, 24, 27, .72); } }
        </style>
    </head>
    <body>
        <main>
            <h1>{{ __('library.offline.title') }}</h1>
            <p>{{ __('library.offline.text') }}</p>
            <a href="{{ route('library.home') }}">{{ __('library.offline.retry') }}</a>
        </main>
    </body>
</html>
