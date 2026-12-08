<?php

/*
| Filament paket çevirisi geçersiz kılma: terminoloji tek kelime ("Parola"); lang/vendor mekanizmasıyla birleştirilir.
*/

return [
    'actions' => [
        'request_password_reset' => [
            'label' => 'Parolanızı mı Unuttunuz?',
        ],
    ],
    'form' => [
        'password' => [
            'label' => 'Parola',
        ],
    ],
];
