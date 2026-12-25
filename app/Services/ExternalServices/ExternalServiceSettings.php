<?php

namespace App\Services\ExternalServices;

use App\Models\ExternalServiceSetting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Throwable;

class ExternalServiceSettings
{
    /** @var array<string, ExternalServiceSetting>|null */
    private ?array $loaded = null;

    public function flush(): void
    {
        $this->loaded = null;
    }

    /** A provider that was never switched off is allowed; credentials are checked separately. */
    public function isEnabled(string $service): bool
    {
        $stored = $this->get($service, 'enabled');

        return $stored === null || filter_var($stored, FILTER_VALIDATE_BOOL);
    }

    /**
     * The secret saved from the admin only. Values that come from .env are never returned here.
     */
    public function storedSecret(string $service, string $key): ?string
    {
        try {
            $setting = $this->find($service, $key);

            return $setting?->is_secret ? $this->normalize($setting->resolvedValue()) : null;
        } catch (Throwable) {
            return null;
        }
    }

    public function get(string $service, string $key, mixed $fallback = null): ?string
    {
        return $this->resolve($service, $key, $fallback, false);
    }

    public function getSecret(string $service, string $key, mixed $fallback = null): ?string
    {
        return $this->resolve($service, $key, $fallback, true);
    }

    public function set(string $service, string $key, ?string $value, bool $isSecret): ExternalServiceSetting
    {
        $setting = ExternalServiceSetting::query()->firstOrNew([
            'service' => $service,
            'key' => $key,
        ]);

        $setting->is_secret = $isSecret;

        if ($isSecret) {
            $setting->value = null;
            $setting->encrypted_value = $this->filled($value) ? Crypt::encryptString(trim((string) $value)) : null;
        } else {
            $setting->value = $this->filled($value) ? trim((string) $value) : null;
            $setting->encrypted_value = null;
        }

        $setting->save();

        return $setting;
    }

    public function delete(string $service, string $key): void
    {
        ExternalServiceSetting::query()
            ->where('service', $service)
            ->where('key', $key)
            ->delete();

        $this->flush();
    }

    /**
     * @param  array<int, string>  $keys
     */
    public function isConfigured(string $service, array $keys, bool $secret = true): bool
    {
        foreach ($keys as $key) {
            $value = $secret ? $this->getSecret($service, $key) : $this->get($service, $key);

            if (! $this->filled($value)) {
                return false;
            }
        }

        return true;
    }

    public function maskedSecret(string $service, string $key, mixed $fallback = null): ?string
    {
        return $this->filled($this->getSecret($service, $key, $fallback)) ? '**********' : null;
    }

    public function hasStoredValue(string $service, string $key): bool
    {
        try {
            $setting = $this->find($service, $key);

            return $setting !== null && ($setting->value !== null || $setting->encrypted_value !== null);
        } catch (Throwable) {
            return false;
        }
    }

    private function find(string $service, string $key): ?ExternalServiceSetting
    {
        $this->loaded ??= ExternalServiceSetting::query()->get()
            ->keyBy(fn (ExternalServiceSetting $setting): string => $setting->service.'|'.$setting->key)
            ->all();

        return $this->loaded[$service.'|'.$key] ?? null;
    }

    private function resolve(string $service, string $key, mixed $fallback, bool $secret): ?string
    {
        try {
            $setting = $this->find($service, $key);
        } catch (Throwable) {
            return $this->normalize($fallback);
        }

        if ($setting === null) {
            return $this->normalize($fallback);
        }

        try {
            $value = $setting->resolvedValue();
        } catch (DecryptException) {
            return $this->normalize($fallback);
        }

        return $this->filled($value) ? trim((string) $value) : $this->normalize($fallback);
    }

    private function normalize(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = trim((string) $value);

        return $normalized !== '' ? $normalized : null;
    }

    private function filled(mixed $value): bool
    {
        return trim((string) $value) !== '';
    }
}
