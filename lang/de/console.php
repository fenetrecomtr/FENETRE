<?php

/*
| Konsol komutlarının (kurtarma, rol, saklama süresi ve panel adresi) çıktı metinleri.
*/

return [
    'account_missing' => 'Mit dieser E-Mail-Adresse ist kein Konto registriert.',
    'owner_granted' => 'Das Konto ist jetzt ein aktiver Inhaber; bei der ersten Anmeldung wird die MFA-Einrichtung verlangt.',
    'mfa_reset' => 'MFA wurde zurückgesetzt; das Konto muss sie bei der nächsten Anmeldung neu einrichten.',
    'roles_owner_exists' => 'Es gibt bereits einen Inhaber; es wurde nichts geändert.',
    'roles_no_active' => 'Es gibt keinen aktiven Benutzer, daher konnte kein Inhaber zugewiesen werden. Erstellen Sie das Administratorkonto mit `db:seed --class=AdminUserSeeder`.',
    'roles_migrated' => 'Rollen wurden :count Konto zugewiesen.|Rollen wurden :count Konten zugewiesen.',
    'activity_pruned' => ':count Aktivitätseintrag wurde gelöscht.|:count Aktivitätseinträge wurden gelöscht.',
    'activity_retention_too_short' => 'Die Aufbewahrungsdauer ist zu kurz (mindestens :default Tage, bei Sicherheitsprotokollen mindestens :security Tage); es wurden keine Einträge gelöscht.',
    'login_attempts_pruned' => ':count Anmeldeversuch wurde gelöscht.|:count Anmeldeversuche wurden gelöscht.',
    'login_attempts_retention_too_short' => 'Die Aufbewahrungsdauer ist zu kurz (mindestens :days Tage); es wurden keine Einträge gelöscht.',
    'panel_reset_unsaved' => 'Die Einstellung in der Datenbank konnte nicht geschrieben werden; nur die Spiegelung wurde zurückgesetzt. Wiederholen Sie den Befehl, sobald die Datenbank wieder verfügbar ist.',
    'panel_changed' => 'Wenn Sie den Routen-Cache verwenden, führen Sie `php artisan route:cache` aus; passen Sie die Nginx-Zeile für die Anmeldebegrenzung an die neue Adresse an.',
    'panel_address' => 'Panel-Adresse: :url',
    'panel_login' => 'Anmeldeseite: :url',
    'panel_out_of_sync' => 'Die Einstellung in der Datenbank weicht ab oder ist nicht lesbar (:stored). Gleichen Sie sie mit `panel:path --sync` ab.',

    'design' => [
        'adoption_directory' => ':directory (:files Ansichten)',
        'adoption_row' => 'Komponenten :components · Roh-Tags :raw · Inline-Stile :styles',
        'adoption_total' => 'Summe aus Roh-Tags und Inline-Stilen: :count (Ziel 0; der Rest steht in der Ausnahmetabelle des Tests).',
        'tokens_extension' => 'Der Dateiname muss auf .tokens.json enden.',
        'tokens_written' => 'Tokens geschrieben: :path',
    ],
    'lang_add' => [
        'invalid_code' => 'Der Sprachcode muss aus 2 bis 3 Kleinbuchstaben bestehen (z. B. es).',
        'exists' => 'Die Sprache :code ist bereits vorhanden.',
        'invalid_name' => 'Der Sprachname darf nicht leer sein und keine Anführungszeichen oder Backslashes enthalten.',
        'invalid_region' => 'Der Regionscode muss aus 2 Großbuchstaben bestehen (z. B. ES).',
        'created' => 'Gerüst lang/:code erstellt.',
        'config_malformed' => 'config/locales.php hat nicht das erwartete Format; die Sprache wurde nicht registriert.',
        'config_manual' => 'Tragen Sie sie von Hand in die Liste „supported“ in config/locales.php ein: :entry',
        'registered' => ':entry (:region) wurde in config/locales.php eingetragen.',
        'config_hint' => 'Tragen Sie dies in die Liste „supported“ in config/locales.php ein: :entry',
        'fill_hint' => 'Die Werte lassen sich unter System > Übersetzungsverwaltung ausfüllen.',
    ],
    'lang_check' => [
        'consistent' => 'Die Sprachdateien sind konsistent.',
        'issues_found' => ':count Problem gefunden.|:count Probleme gefunden.',
        'columns' => ['Art', 'Sprache', 'Datei', 'Schlüssel', 'Einzelheiten'],
    ],
    'permissions' => [
        'consistent' => 'Der Berechtigungskatalog ist konsistent.',
        'no_policy' => 'Resource ohne Policy: :resource',
        'ungated_page' => 'Seite ohne Berechtigungsprüfung: :class',
        'ungated_widget' => 'Widget ohne Berechtigungsprüfung: :class',
        'malformed' => 'Fehlerhaft aufgebaute Berechtigung: :value',
        'duplicate' => 'Ein Berechtigungswert ist doppelt vorhanden.',
        'not_owner' => 'In der Rolle Inhaber fehlende Berechtigung: :value',
        'dead' => 'Tote Berechtigung (wird nirgends durchgesetzt): :value',
    ],
];
