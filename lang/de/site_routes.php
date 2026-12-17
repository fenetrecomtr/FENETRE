<?php

/*
| Genel site: yol dizini komut çıktısı.
*/

return [
    'actions' => [
        'rebuild' => 'URLs neu aufbauen',
        'rebuild_heading' => 'Website-URLs neu aufbauen?',
        'rebuild_description' => 'Alle URLs von Seiten, Beiträgen und Profilen werden nach den aktuellen URL-Regeln neu berechnet. Geänderte alte URLs leiten dauerhaft (301) auf die neuen weiter; Inhalte bleiben unverändert.',
        'rebuild_failed' => 'Die URLs konnten nicht neu aufgebaut werden: :message',
    ],
    'commands' => [
        'routes_rebuilt' => 'Routenindex neu aufgebaut: :count aktuelle Route.|Routenindex neu aufgebaut: :count aktuelle Routen.',
    ],
];
