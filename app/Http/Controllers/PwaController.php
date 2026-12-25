<?php

namespace App\Http\Controllers;

use App\Services\Library\LibrarySettings;
use App\Http\Middleware\SetAdminLocale;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PwaController extends Controller
{
    public function manifest(LibrarySettings $librarySettings): JsonResponse
    {
        // The browser reads this file without a session, so a private library keeps its name to itself.
        $name = $librarySettings->isPrivate() ? __('library.brand') : $librarySettings->libraryName();
        $icon = static fn (int $size, string $purpose): array => [
            'src' => asset("branding/shelfvault-icon-{$size}.png"),
            'sizes' => "{$size}x{$size}",
            'type' => 'image/png',
            'purpose' => $purpose,
        ];

        return response()->json([
            'id' => route('library.home'),
            'name' => $name,
            'short_name' => mb_substr($name, 0, 20),
            'lang' => app()->getLocale(),
            'start_url' => route('library.home'),
            'scope' => route('library.home'),
            'display' => 'standalone',
            'background_color' => '#050507',
            'theme_color' => '#111217',
            'icons' => [$icon(192, 'any'), $icon(512, 'any')],
        ], 200, ['Content-Type' => 'application/manifest+json'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function locale(string $locale): RedirectResponse
    {
        abort_unless(array_key_exists($locale, config('shelfvault.locales')), 404);

        return redirect()->back(fallback: route('library.home'))->withCookie(cookie()->forever(SetAdminLocale::COOKIE, $locale));
    }

    public function offline(): View
    {
        return view('offline');
    }
}
