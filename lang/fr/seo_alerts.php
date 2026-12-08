<?php

return [
    'validation' => [
        'jsonld_context' => 'Données structurées : @context ne peut être que schema.org.',
        'contact_invalid' => 'La valeur du contact doit être une adresse e-mail, un numéro de téléphone ou une URL https valide, sans saut de ligne ni espace.',
    ],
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
        'notified_soon' => 'Le fichier security.txt arrive bientôt à expiration ; :count administrateurs ont été notifiés.',
        'notified_expired' => 'Le fichier security.txt a expiré ; :count administrateurs ont été notifiés.',
    ],
];
