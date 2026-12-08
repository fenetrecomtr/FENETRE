<?php

/*
| Systemoberflächen der öffentlichen Website: Hilfebereich auf Fehlerseiten (Suche, Hauptbereiche, Aktionen) und Offline-Seite.
| Fehlertitel und -meldungen stehen in `ops_errors`, E-Mail-Texte in `site_ops.mail`.
*/

return [
    'errors' => [
        'status_label' => 'Fehlercode',
        'home' => 'Zur Startseite',
        'retry' => 'Erneut versuchen',
        'search_title' => 'Website durchsuchen',
        'search_label' => 'Suchbegriff',
        'search_placeholder' => 'Wonach haben Sie gesucht?',
        'search_submit' => 'Suchen',
        'sections_title' => 'Hauptbereiche',
        'sections_hint' => 'Über diese Bereiche finden Sie, was Sie brauchen.',
    ],
    'offline' => [
        'title' => 'Keine Verbindung',
        'body' => 'Sie scheinen offline zu sein. Diese Seite aktualisiert sich von selbst, sobald die Verbindung wieder besteht; Sie können es auch jetzt erneut versuchen.',
        'retry' => 'Erneut versuchen',
    ],
];
