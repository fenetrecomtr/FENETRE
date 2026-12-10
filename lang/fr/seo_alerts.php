<?php

return [
    'security_expiry' => [
        'soon' => [
            'title' => 'Le fichier security.txt arrive bientôt à expiration',
            'body' => 'Le fichier security.txt expire le :date. Renouvelez-le sur la page Paramètres SEO pour qu’il reste publié.',
        ],
        'expired' => [
            'title' => 'Le fichier security.txt a expiré',
            'body' => 'Le fichier security.txt a expiré le :date et n’est plus publié. Saisissez une nouvelle date sur la page Paramètres SEO.',
        ],
    ],
    'command' => [
        'disabled' => 'Le fichier security.txt n’est pas activé ; il n’y a rien à vérifier.',
        'ok' => 'La date d’expiration du fichier security.txt est suffisamment lointaine.',
        'notified_soon' => '{0} Le fichier security.txt arrive bientôt à expiration ; aucun administrateur n’a été notifié.|{1} Le fichier security.txt arrive bientôt à expiration ; :count administrateur a été notifié.|[2,*] Le fichier security.txt arrive bientôt à expiration ; :count administrateurs ont été notifiés.',
        'notified_expired' => '{0} Le fichier security.txt a expiré ; aucun administrateur n’a été notifié.|{1} Le fichier security.txt a expiré ; :count administrateur a été notifié.|[2,*] Le fichier security.txt a expiré ; :count administrateurs ont été notifiés.',
    ],
];
