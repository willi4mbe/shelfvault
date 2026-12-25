<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Installer\InstallationState;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminAuthController extends Controller
{
    private const MAX_ATTEMPTS_PER_ACCOUNT = 5;

    private const MAX_ATTEMPTS_PER_IP = 20;

    private const DECAY_SECONDS = 60;

    public function show(InstallationState $installationState): RedirectResponse|View
    {
        if (! $installationState->installed()) {
            return redirect()->to('/install.php');
        }

        if (Auth::check()) {
            return redirect()->route('admin');
        }

        return view('admin.login');
    }

    public function store(Request $request, InstallationState $installationState): RedirectResponse
    {
        if (! $installationState->installed()) {
            return redirect()->to('/install.php');
        }

        if (Auth::check()) {
            return redirect()->route('admin');
        }

        $data = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ], [], [
            'identifier' => __('admin.auth.identifier_label'),
            'password' => __('admin.auth.password_label'),
        ]);

        $limits = $this->loginLimits($request, $data['identifier']);
        $this->ensureNotThrottled($limits);

        $user = User::query()
            ->where('login', $data['identifier'])
            ->orWhere('email', $data['identifier'])
            ->first();

        // Always hash once, so the response time does not reveal which logins exist.
        $passwordMatches = Hash::check($data['password'], $user?->password ?? $this->dummyHash());

        if (! $user || ! $passwordMatches) {
            foreach (array_keys($limits) as $key) {
                RateLimiter::hit($key, self::DECAY_SECONDS);
            }

            throw ValidationException::withMessages([
                'identifier' => __('admin.auth.failed'),
            ]);
        }

        foreach (array_keys($limits) as $key) {
            RateLimiter::clear($key);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        app()->setLocale($this->resolvedLocale($user->preferred_locale));

        return redirect()->intended(route('admin'));
    }

    public function destroy(Request $request, InstallationState $installationState): RedirectResponse
    {
        if (! $installationState->installed()) {
            return redirect()->to('/install.php');
        }

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function dummyHash(): string
    {
        return Cache::rememberForever('shelfvault.login.dummy_hash.'.config('hashing.bcrypt.rounds'), fn (): string => Hash::make(Str::random(40)));
    }

    /**
     * The per-IP limit also covers attempts that rotate through different identifiers.
     *
     * @return array<string, int>
     */
    private function loginLimits(Request $request, string $identifier): array
    {
        return [
            'login:account:'.sha1(Str::lower(trim($identifier)).'|'.$request->ip()) => self::MAX_ATTEMPTS_PER_ACCOUNT,
            'login:ip:'.sha1((string) $request->ip()) => self::MAX_ATTEMPTS_PER_IP,
        ];
    }

    /**
     * @param  array<string, int>  $limits
     */
    private function ensureNotThrottled(array $limits): void
    {
        foreach ($limits as $key => $maxAttempts) {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                throw ValidationException::withMessages([
                    'identifier' => __('admin.auth.throttled', ['seconds' => RateLimiter::availableIn($key)]),
                ]);
            }
        }
    }

    private function resolvedLocale(?string $locale): string
    {
        if (is_string($locale) && array_key_exists($locale, config('shelfvault.locales'))) {
            return $locale;
        }

        return config('app.locale', 'en');
    }
}
