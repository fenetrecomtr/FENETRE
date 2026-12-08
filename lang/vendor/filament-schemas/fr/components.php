<?php

/*
| Filament paket çevirisinin eksik anahtarları (paket bu dilde tamamlanmamış); Laravel'in lang/vendor mekanizmasıyla paket dosyasına eklenir.
| Denetim: php artisan lang:check --vendor
*/

return [
    'callout' => [
        'statuses' => [
            'danger' => 'Erreur :',
            'info' => 'Remarque :',
            'success' => 'Succès :',
            'warning' => 'Avertissement :',
        ],
    ],
    'section' => [
        'actions' => [
            'collapse' => [
                'label' => 'Réduire la section',
            ],
            'expand' => [
                'label' => 'Développer la section',
            ],
        ],
    ],
    'tabs' => [
        'actions' => [
            'more' => [
                'label' => 'Autres onglets',
            ],
        ],
    ],
    'wizard' => [
        'header' => [
            'step' => [
                'statuses' => [
                    'completed' => 'Terminée',
                    'upcoming' => 'Non terminée',
                ],
            ],
        ],
    ],
];
