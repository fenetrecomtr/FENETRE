<?php

/*
| Filament paket çevirisinin eksik anahtarları (paket bu dilde tamamlanmamış); Laravel'in lang/vendor mekanizmasıyla paket dosyasına eklenir.
| Denetim: php artisan lang:check --vendor
*/

return [
    'form' => [
        'or_groups' => [
            'group' => [
                'label' => 'Groep',
            ],
            'block' => [
                'picker_group' => 'Logica',
            ],
        ],
    ],
    'max_rules_reached_tooltip' => 'Je hebt het maximum van :count regels bereikt.',
];
