<?php

// The VERSION file ships with every release: a value kept in .env would go stale after an update.
$version = trim((string) @file_get_contents(base_path('VERSION')));

return [
    'version' => $version !== '' ? $version : '0.1.0-dev',

    'installer' => [
        'lock_path' => env('SHELFVAULT_INSTALLED_LOCK', storage_path('app/shelfvault/installed.lock')),
    ],

    'updates' => [
        'manifest_url' => env('SHELFVAULT_UPDATE_MANIFEST_URL', ''),
        'repository' => env('SHELFVAULT_RELEASE_REPOSITORY', 'willi4mbe/shelfvault'),
        'api_base_url' => env('SHELFVAULT_RELEASE_API_BASE_URL', 'https://api.github.com'),
        'timeout' => (int) env('SHELFVAULT_RELEASE_TIMEOUT', 5),
        'download_timeout' => (int) env('SHELFVAULT_UPDATE_DOWNLOAD_TIMEOUT', 60),
        'installation_mode' => env('SHELFVAULT_INSTALLATION_MODE', 'auto'),
        'backup_required' => true,
        'app_root' => base_path(),
    ],

    'locales' => [
        'en' => 'English',
        'fr' => 'Français',
    ],
];
