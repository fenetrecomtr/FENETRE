<?php

/*
| Filament paket çevirisinin eksik anahtarları (paket bu dilde tamamlanmamış); Laravel'in lang/vendor mekanizmasıyla paket dosyasına eklenir.
| Denetim: php artisan lang:check --vendor
*/

return [
    'skip_to_content' => [
        'label' => 'Aller au contenu',
    ],
    'actions' => [
        'open_database_notifications' => [
            'label_with_unread_count' => '{1} Notifications, :count notification non lue|[2,*] Notifications, :count notifications non lues',
        ],
        'theme_switcher' => [
            'label' => 'Thème',
        ],
    ],
    'navigation' => [
        'label' => 'Navigation latérale',
    ],
    'topbar' => [
        'label' => 'Barre supérieure',
    ],
    'tenant_menu' => [
        'search_field' => [
            'label' => 'Recherche d\'organisation',
            'placeholder' => 'Rechercher',
        ],
    ],
];
