<?php

/*
| Filament paket çevirisinin eksik anahtarları (paket bu dilde tamamlanmamış); Laravel'in lang/vendor mekanizmasıyla paket dosyasına eklenir.
| Denetim: php artisan lang:check --vendor
*/

return [
    'skip_to_content' => [
        'label' => 'Ga naar inhoud',
    ],
    'actions' => [
        'open_database_notifications' => [
            'label_with_unread_count' => '{1} Meldingen, :count ongelezen melding|[2,*] Meldingen, :count ongelezen meldingen',
        ],
        'theme_switcher' => [
            'label' => 'Thema',
        ],
    ],
    'navigation' => [
        'label' => 'Zijnavigatie',
    ],
    'topbar' => [
        'label' => 'Bovenbalk',
    ],
];
