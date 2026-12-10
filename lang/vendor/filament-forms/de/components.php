<?php

/*
| Filament paket çevirisi geçersiz kılma: "oluştur ve yeni oluştur" düğmesi etiketi ("&" yerine sözcük).
| Laravel'in lang/vendor mekanizmasıyla paket dosyasıyla birleştirilir.
*/

return [
    'select' => [
        'actions' => [
            'create_option' => [
                'modal' => [
                    'actions' => [
                        'create_another' => [
                            'label' => 'Erstellen und weiteren Eintrag erstellen',
                        ],
                    ],
                ],
            ],
        ],
    ],
];
