<?php

/*
| Filament paket çevirisi geçersiz kılma: terminoloji tek kelime ("Parola"); lang/vendor mekanizmasıyla birleştirilir.
*/

return [
    'modal' => [
        'form' => [
            'password' => [
                'label' => 'Mevcut Parolanızı Girin',
                'validation_attribute' => 'parola',
            ],
        ],
    ],
];
