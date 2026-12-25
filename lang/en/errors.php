<?php

return [
    'home' => 'Back to the library',
    '403' => [
        'title' => 'Access denied',
        'text' => 'You are not allowed to open this page.',
    ],
    '404' => [
        'title' => 'Page not found',
        'text' => 'This page or item does not exist, or is no longer here.',
    ],
    '419' => [
        'title' => 'This page has expired',
        'text' => 'It stayed open too long. Go back, reload it, then try again.',
    ],
    '429' => [
        'title' => 'Too many requests',
        'text' => 'Wait a minute, then try again.',
    ],
    '500' => [
        'title' => 'Something went wrong',
        'text' => 'ShelfVault met a problem. Your collection is safe. The administrator can find the details in storage/logs.',
    ],
    '503' => [
        'title' => 'Back in a moment',
        'text' => 'ShelfVault is being updated. Try again in a minute.',
    ],
];
