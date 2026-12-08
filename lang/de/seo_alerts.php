<?php

return [
    'validation' => [
        'jsonld_context' => 'Strukturierte Daten: @context darf nur schema.org sein.',
        'contact_invalid' => 'Der Kontaktwert muss eine gültige E-Mail-Adresse, Telefonnummer oder https-URL sein und darf weder Zeilenumbrüche noch Leerzeichen enthalten.',
    ],
    'security_expiry' => [
        'soon' => [
            'title' => 'security.txt läuft bald ab',
            'body' => 'Die Datei security.txt läuft am :date ab. Erneuern Sie sie auf der Seite SEO-Einstellungen, damit sie veröffentlicht bleibt.',
        ],
        'expired' => [
            'title' => 'security.txt ist abgelaufen',
            'body' => 'Die Datei security.txt ist am :date abgelaufen und wird nicht mehr veröffentlicht. Geben Sie auf der Seite SEO-Einstellungen ein neues Datum ein.',
        ],
    ],
    'command' => [
        'disabled' => 'security.txt ist nicht aktiviert; es gibt nichts zu prüfen.',
        'ok' => 'Das Ablaufdatum der security.txt liegt weit genug in der Zukunft.',
        'notified_soon' => 'security.txt läuft bald ab; :count Administratoren wurden benachrichtigt.',
        'notified_expired' => 'security.txt ist abgelaufen; :count Administratoren wurden benachrichtigt.',
    ],
];
