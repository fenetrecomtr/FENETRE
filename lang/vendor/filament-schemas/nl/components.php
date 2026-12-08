<?php

/*
| Filament paket çevirisinin eksik anahtarları (paket bu dilde tamamlanmamış); Laravel'in lang/vendor mekanizmasıyla paket dosyasına eklenir.
| Denetim: php artisan lang:check --vendor
*/

return [
    'callout' => [
        'statuses' => [
            'danger' => 'Fout:',
            'info' => 'Opmerking:',
            'success' => 'Gelukt:',
            'warning' => 'Waarschuwing:',
        ],
    ],
    'section' => [
        'actions' => [
            'collapse' => [
                'label' => 'Sectie inklappen',
            ],
            'expand' => [
                'label' => 'Sectie uitklappen',
            ],
        ],
    ],
    'tabs' => [
        'actions' => [
            'more' => [
                'label' => 'Meer tabbladen',
            ],
        ],
    ],
    'wizard' => [
        'header' => [
            'step' => [
                'statuses' => [
                    'completed' => 'Voltooid',
                    'upcoming' => 'Niet voltooid',
                ],
            ],
        ],
    ],
];
