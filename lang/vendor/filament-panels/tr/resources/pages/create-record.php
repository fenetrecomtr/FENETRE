<?php

/*
| Filament paket çevirisi geçersiz kılma: sayfa başlığı her sözcük büyük harfle (B-26) ve "oluştur ve yeni oluştur" düğmesi etiketi ("&" yerine sözcük).
| Laravel'in lang/vendor mekanizmasıyla paket dosyasıyla birleştirilir.
*/

return [
    'title' => ':label Oluştur',

    'form' => [
        'actions' => [
            'create_another' => [
                'label' => 'Oluştur ve Yeni Oluştur',
            ],
        ],
    ],
];
