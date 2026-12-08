<?php

/*
| Filament paket çevirisi geçersiz kılma: terminoloji tek kelime ("Parola"); lang/vendor mekanizmasıyla birleştirilir.
*/

return [
    'form' => [
        'password' => [
            'label' => 'Yeni Parola',
            'validation_attribute' => 'parola',
        ],
        'password_confirmation' => [
            'label' => 'Yeni Parolayı Onayla',
            'validation_attribute' => 'parola onayı',
        ],
        'current_password' => [
            'label' => 'Güncel Parola',
            'below_content' => 'Güvenliğiniz için lütfen güncel parolanızı girin.',
            'validation_attribute' => 'güncel parola',
        ],
    ],
];
