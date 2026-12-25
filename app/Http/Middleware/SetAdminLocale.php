<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Installer\InstallationState;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SetAdminLocale
{
    public const COOKIE = 'shelfvault_locale';

    public function __construct(private readonly InstallationState $installationState) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Visitors get the language they picked, otherwise the one the library's owner uses.
        $locale = Auth::check()
            ? Auth::user()->preferred_locale
            : ($request->cookie(self::COOKIE) ?? $this->ownerLocale());

        if (is_string($locale) && array_key_exists($locale, config('shelfvault.locales'))) {
            app()->setLocale($locale);
        }

        return $next($request);
    }

    private function ownerLocale(): ?string
    {
        if (! $this->installationState->installed()) {
            return null;
        }

        // A language preference is never worth an error page, for example while the database restarts.
        return rescue(fn (): ?string => User::query()->orderBy('id')->value('preferred_locale'), report: false);
    }
}
