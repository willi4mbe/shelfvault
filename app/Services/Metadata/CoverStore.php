<?php

namespace App\Services\Metadata;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Downloads remote covers. The provider response is not trusted: only real images are stored,
 * under an extension taken from their content rather than from the URL or the headers.
 */
class CoverStore
{
    private const MAX_BYTES = 8 * 1024 * 1024;

    private const EXTENSIONS = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_WEBP => 'webp',
    ];

    /**
     * @return string|null Path on the public disk, or null when the file is not a usable image.
     */
    public function import(string $url, string $prefix, string $name): ?string
    {
        if (! $this->isPublicUrl($url)) {
            return null;
        }

        $response = Http::accept('image/*')
            ->timeout((int) config('barcode.cover_timeout', 8))
            ->withOptions(['allow_redirects' => [
                'max' => 3,
                'on_redirect' => function ($request, $response, $uri): void {
                    if (! $this->isPublicUrl((string) $uri)) {
                        throw new \RuntimeException('Cover redirected to a private address.');
                    }
                },
            ]])
            ->get($url);

        if (! $response->successful()) {
            return null;
        }

        $bytes = $response->body();
        $extension = $this->imageExtension($bytes);

        if ($extension === null) {
            return null;
        }

        $path = sprintf('covers/%s-%s-%s.%s', $prefix, Str::limit(Str::slug($name), 80, '') ?: 'cover', Str::lower(Str::random(8)), $extension);

        return Storage::disk('public')->put($path, $bytes) ? $path : null;
    }

    private function imageExtension(string $bytes): ?string
    {
        if ($bytes === '' || strlen($bytes) > self::MAX_BYTES) {
            return null;
        }

        $info = @getimagesizefromstring($bytes);

        return is_array($info) ? (self::EXTENSIONS[$info[2]] ?? null) : null;
    }

    /** Barcode databases return arbitrary image hosts: never let one reach the local network. */
    private function isPublicUrl(string $url): bool
    {
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = trim((string) parse_url($url, PHP_URL_HOST), '[]');

        if (! in_array($scheme, ['http', 'https'], true) || $host === '' || strtolower($host) === 'localhost') {
            return false;
        }

        $addresses = filter_var($host, FILTER_VALIDATE_IP) !== false ? [$host] : (gethostbynamel($host) ?: []);

        foreach ($addresses as $address) {
            if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return false;
            }
        }

        return true;
    }
}
