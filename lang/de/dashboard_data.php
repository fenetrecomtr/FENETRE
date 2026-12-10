<?php

/*
| Texte der Datenschicht des Dashboards: Sicherheitshinweise, Meldungen zur Einstellungsprüfung und Befehlsausgaben.
| Titel und Sätze folgen der deutschen Rechtschreibung.
*/

return [

    'security' => [
        'checks' => [
            'security_txt' => [
                'title' => 'Gültigkeit von security.txt',
                'disabled' => 'security.txt ist nicht veröffentlicht; Sicherheitsforscher können Sie nicht erreichen.',
                'missing_expires' => 'In der Datei security.txt fehlt das Pflichtfeld „Expires“.',
                'expired' => 'security.txt ist am :date abgelaufen und wird nicht mehr ausgeliefert.',
                'expiring' => 'security.txt läuft in :days Tag (:date) ab. Verlängern Sie die Gültigkeit.|security.txt läuft in :days Tagen (:date) ab. Verlängern Sie die Gültigkeit.',
            ],
            'signing_key' => [
                'title' => 'Lizenz-Signaturschlüssel',
                'no_active_key' => 'Es gibt aktive Lizenzen, aber keinen aktiven Signaturschlüssel.',
                'rotation_due' => 'Der aktive Signaturschlüssel ist seit :days Tag im Einsatz und es ist kein nächster Schlüssel bereit. Planen Sie einen Schlüsselwechsel.|Der aktive Signaturschlüssel ist seit :days Tagen im Einsatz und es ist kein nächster Schlüssel bereit. Planen Sie einen Schlüsselwechsel.',
            ],
            'admin_mfa' => [
                'title' => 'Mehrstufige Authentifizierung der Administratoren',
                'uncovered' => 'Für :count Administratorkonto ist keine mehrstufige Authentifizierung eingerichtet.|Für :count Administratorkonten ist keine mehrstufige Authentifizierung eingerichtet.',
            ],
            'failed_logins' => [
                'title' => 'Fehlgeschlagene Anmeldeversuche',
                'spike' => 'In der letzten Stunde gab es :count Versuch mit falschem Passwort.|In der letzten Stunde gab es :count Versuche mit falschem Passwort.',
            ],
            'locked_accounts' => [
                'title' => 'Gesperrte Konten',
                'locked' => ':count Administratorkonto ist derzeit gesperrt.|:count Administratorkonten sind derzeit gesperrt.',
            ],
            'unsigned_release' => [
                'title' => 'Nicht signierte Versionen',
                'unsigned' => 'Bei :count veröffentlichten Version fehlen Prüfsumme oder Signatur; Clients können das Paket nicht verifizieren.|Bei :count veröffentlichten Versionen fehlen Prüfsumme oder Signatur; Clients können das Paket nicht verifizieren.',
            ],
            'failed_jobs' => [
                'title' => 'Fehlgeschlagene Hintergrundaufgaben',
                'failed' => 'In den letzten 24 Stunden ist :count Hintergrundaufgabe fehlgeschlagen.|In den letzten 24 Stunden sind :count Hintergrundaufgaben fehlgeschlagen.',
            ],
            'realtime' => [
                'title' => 'Echtzeitverbindung',
                'unreachable' => 'Der Echtzeitserver (Port :port) ist nicht erreichbar; die Oberflächen aktualisieren sich per Abfrage.',
            ],
            'search' => [
                'title' => 'Suchmaschine',
                'unreachable' => 'Die erweiterte Suchmaschine ist nicht erreichbar; die Suche nutzt vorübergehend die Datenbank-Engine.',
            ],
            'debug_mode' => [
                'title' => 'Debug-Modus',
                'enabled' => 'Der Debug-Modus ist im Produktivbetrieb aktiv; ausführliche Fehlerseiten können interne Informationen preisgeben.',
            ],
        ],
    ],

    'preferences' => [
        'version_conflict' => 'Das Layout wurde in einem anderen Tab geändert. Laden Sie die Seite neu und versuchen Sie es erneut.',
        'unknown_widget' => 'Ungültige Widget-Auswahl.',
        'not_hideable' => 'Dieses Widget kann nicht ausgeblendet werden.',
        'invalid_span' => 'Ungültige Widget-Breite.',
    ],

    'commands' => [
        'snapshot_done' => 'Tägliche Kennzahlenhistorie geschrieben (:count neue Zeile).|Tägliche Kennzahlenhistorie geschrieben (:count neue Zeilen).',
        'warm_done' => 'Dashboard-Cache vorgewärmt.',
        'prune_done' => 'Bereinigt: :dismissals Zurückstellungen, :recent Zeilen zuletzt geöffneter Einträge.',
    ],

];
