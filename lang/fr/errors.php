<?php

return [
    'home' => 'Retour à la bibliothèque',
    '403' => [
        'title' => 'Accès refusé',
        'text' => 'Vous n’avez pas le droit d’ouvrir cette page.',
    ],
    '404' => [
        'title' => 'Page introuvable',
        'text' => 'Cette page ou cet objet n’existe pas, ou n’est plus ici.',
    ],
    '419' => [
        'title' => 'Cette page a expiré',
        'text' => 'Elle est restée ouverte trop longtemps. Revenez en arrière, rechargez-la, puis réessayez.',
    ],
    '429' => [
        'title' => 'Trop de demandes',
        'text' => 'Attendez une minute, puis réessayez.',
    ],
    '500' => [
        'title' => 'Un problème est survenu',
        'text' => 'ShelfVault a rencontré un problème. Votre collection n’est pas touchée. L’administrateur trouvera les détails dans storage/logs.',
    ],
    '503' => [
        'title' => 'De retour dans un instant',
        'text' => 'ShelfVault est en cours de mise à jour. Réessayez dans une minute.',
    ],
];
