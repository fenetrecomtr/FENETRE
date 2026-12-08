<?php

/*
| Filament paket çevirisinin eksik anahtarları (paket bu dilde tamamlanmamış); Laravel'in lang/vendor mekanizmasıyla paket dosyasına eklenir.
| Denetim: php artisan lang:check --vendor
*/

return [
    'filter' => [
        'label' => 'Filtrer les données du graphique',
    ],
    'filters' => [
        'actions' => [
            'apply' => [
                'label' => 'Appliquer',
            ],
            'reset' => [
                'label' => 'Réinitialiser',
            ],
        ],
    ],
    'empty' => [
        'heading' => 'Aucune donnée à afficher',
    ],
];
