<?php

/*
| Genel site: yol dizini komut çıktısı.
*/

return [
    'actions' => [
        'rebuild' => 'Reconstruire les URL',
        'rebuild_heading' => 'Reconstruire les URL du site ?',
        'rebuild_description' => 'Toutes les URL des pages, articles et profils sont recalculées selon les règles d’URL actuelles. Les anciennes URL modifiées redirigent de façon permanente (301) vers les nouvelles ; le contenu n’est pas modifié.',
        'rebuild_failed' => 'Impossible de reconstruire les URL : :message',
    ],
    'commands' => [
        'routes_rebuilt' => 'Index des routes reconstruit : :count route actuelle.|Index des routes reconstruit : :count routes actuelles.',
    ],
];
