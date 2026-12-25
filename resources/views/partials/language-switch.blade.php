@guest
    <nav class="library-language" aria-label="{{ __('library.navigation.language') }}">
        @foreach (config('shelfvault.locales') as $code => $locale)
            <a href="{{ route('locale', $code) }}" hreflang="{{ $code }}" lang="{{ $code }}" title="{{ is_array($locale) ? ($locale['label'] ?? $code) : $locale }}" @if (app()->getLocale() === $code) aria-current="true" @endif>{{ strtoupper($code) }}</a>
        @endforeach
    </nav>
@endguest
