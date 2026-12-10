<?php

return [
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
        'notified_soon' => '{0} security.txt läuft bald ab; es wurde kein Administrator benachrichtigt.|{1} security.txt läuft bald ab; :count Administrator wurde benachrichtigt.|[2,*] security.txt läuft bald ab; :count Administratoren wurden benachrichtigt.',
        'notified_expired' => '{0} security.txt ist abgelaufen; es wurde kein Administrator benachrichtigt.|{1} security.txt ist abgelaufen; :count Administrator wurde benachrichtigt.|[2,*] security.txt ist abgelaufen; :count Administratoren wurden benachrichtigt.',
    ],
];
