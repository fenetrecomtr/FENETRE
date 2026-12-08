<?php

/*
| Lisans sunucusu: enum etiketleri, API hata iletileri ve imza anahtarı komut metinleri.
*/

return [
    'statuses' => [
        'active' => 'Aktiv',
        'suspended' => 'Gesperrt',
        'revoked' => 'Widerrufen',
    ],
    'verdicts' => [
        'active' => 'Aktiv',
        'invalid' => 'Ungültig',
        'expired' => 'Abgelaufen',
        'domain_mismatch' => 'Domain stimmt nicht überein',
        'suspended' => 'Gesperrt',
    ],
    'activation_statuses' => [
        'active' => 'Gebunden',
        'released' => 'Freigegeben',
    ],
    'grant_effects' => [
        'grant' => 'Hinzufügen',
        'deny' => 'Entziehen',
    ],
    'request_statuses' => [
        'open' => 'Offen',
        'in_progress' => 'In Bearbeitung',
        'granted' => 'Gewährt',
        'declined' => 'Abgelehnt',
        'cancelled' => 'Storniert',
    ],
    'release_statuses' => [
        'processing' => 'Wird verarbeitet',
        'failed' => 'Fehlgeschlagen',
        'draft' => 'Entwurf',
        'published' => 'Veröffentlicht',
        'withdrawn' => 'Zurückgezogen',
    ],
    'endpoints' => [
        'activate' => 'Aktivierung',
        'check' => 'Prüfung',
        'module/request' => 'Modulanfrage',
        'update/check' => 'Update-Prüfung',
        'update/download' => 'Update-Download',
        'update/package' => 'Paket-Download',
    ],
    'outcomes' => [
        'active' => 'Aktiv',
        'invalid' => 'Ungültig',
        'expired' => 'Abgelaufen',
        'suspended' => 'Gesperrt',
        'domain_mismatch' => 'Domain stimmt nicht überein',
        'validation_failed' => 'Validierung fehlgeschlagen',
        'rate_limited' => 'Rate-Limit erreicht',
        'signing_unavailable' => 'Signatur nicht verfügbar',
        'link_invalid' => 'Ungültiger Link',
        'not_found' => 'Nicht gefunden',
        'error' => 'Fehler',
    ],
    'key_statuses' => [
        'next' => 'Nächster',
        'active' => 'Aktiv',
        'retired' => 'Außer Dienst',
    ],
    'reasons' => [
        'sharing_detected' => 'Wegen des Verdachts auf Lizenzweitergabe automatisch gesperrt.',
    ],
    'errors' => [
        'malformed_json' => 'Der Anfragetext ist kein gültiges JSON-Objekt.',
        'payload_too_large' => 'Der Anfragetext ist zu groß.',
        'unsupported_media_type' => 'Der Inhaltstyp muss JSON sein.',
        'validation_failed' => 'Die Anfragefelder sind ungültig.',
        'rate_limited' => 'Zu viele Anfragen. Bitte versuchen Sie es später erneut.',
        'method_not_allowed' => 'Dieser Endpunkt akzeptiert nur POST.',
        'signing_unavailable' => 'Der Signaturdienst ist derzeit nicht verfügbar.',
        'server_error' => 'Es ist ein unerwarteter Serverfehler aufgetreten.',
        'invalid_download_link' => 'Der Download-Link ist ungültig oder abgelaufen.',
        'not_found' => 'Die angeforderte Ressource wurde nicht gefunden.',
    ],
    'keys' => [
        'generated' => 'Signaturschlüssel erzeugt: :kid (Status: :status).',
        'fingerprint' => 'Fingerabdruck (SHA-256): :fingerprint',
        'healthy' => 'Die Signaturschlüssel sind in Ordnung.',
        'columns' => [
            'key' => 'Schlüssel',
            'issue' => 'Problem',
        ],
        'issues' => [
            'directory_unsafe' => 'Das Schlüsselverzeichnis ist unsicher: Es muss ein absoluter Pfad außerhalb des Projektverzeichnisses sein.',
            'directory_missing' => 'Das Schlüsselverzeichnis existiert nicht.',
            'directory_permissions' => 'Die Berechtigungen des Schlüsselverzeichnisses sind zu offen (nur Eigentümer, 0700).',
            'no_active_key' => 'Es gibt keinen aktiven Signaturschlüssel.',
            'file_missing' => 'Die private Schlüsseldatei fehlt oder ist nicht lesbar.',
            'file_permissions' => 'Die Berechtigungen der privaten Schlüsseldatei sind zu offen (nur Eigentümer lesend, 0400).',
            'file_unreadable' => 'Der private Schlüssel kann nicht geladen werden (beschädigte Datei oder falsche Passphrase).',
            'fingerprint_mismatch' => 'Der private Schlüssel passt nicht zum gespeicherten öffentlichen Schlüssel.',
        ],
        'errors' => [
            'invalid_kid' => 'Die Schlüssel-ID darf nur Kleinbuchstaben, Ziffern und Bindestriche enthalten (höchstens 32 Zeichen).',
            'bits_too_small' => 'Die RSA-Schlüssellänge muss mindestens :bits Bit betragen.',
            'min_client_version_required' => 'Für --next ist --min-client-version (X.Y.Z) erforderlich.',
            'active_exists' => 'Es existiert bereits ein aktiver Schlüssel; verwenden Sie --next für die Rotation.',
            'kid_taken' => 'Diese Schlüssel-ID wird bereits verwendet.',
            'file_exists' => 'Für diese ID existiert bereits eine Schlüsseldatei; sie wird nicht überschrieben.',
            'directory_not_configured' => 'Das Schlüsselverzeichnis ist nicht konfiguriert (LICENSE_SIGNING_KEYS_DIRECTORY).',
            'directory_unsafe' => 'Das Schlüsselverzeichnis muss ein absoluter Pfad außerhalb des Projektverzeichnisses sein (einschließlich storage und public).',
            'generation_failed' => 'Das Schlüsselpaar konnte nicht erzeugt werden.',
            'write_failed' => 'Die private Schlüsseldatei konnte nicht geschrieben werden.',
            'not_next' => 'Nur ein „nächster“ Schlüssel kann aktiviert werden.',
            'licenses_remaining' => 'Noch :count Lizenz(en) sind nicht auf diesen Schlüssel umgestellt.',
            'next_unusable' => 'Die private Datei des nächsten Schlüssels fehlt, hat unsichere Berechtigungen oder passt nicht zum öffentlichen Schlüssel; eine Aktivierung würde alle Lizenzen unsigniert lassen. Reparieren Sie zuerst die Schlüsseldatei.',
            'cannot_retire_active' => 'Ein aktiver Schlüssel kann nicht außer Dienst gestellt werden.',
            'licenses_pinned' => 'Der Schlüssel kann nicht außer Dienst gestellt werden, da Lizenzen daran gebunden sind.',
        ],
    ],
    'health' => [
        'healthy' => 'Der Lizenzserver ist in Ordnung.',
        'columns' => [
            'severity' => 'Stufe',
            'issue' => 'Problem',
        ],
        'severity' => [
            'error' => 'Fehler',
            'warning' => 'Warnung',
        ],
        'issues' => [
            'app_url_not_https' => 'APP_URL beginnt nicht mit https; Download-Links werden von ERP-Clients abgelehnt.',
            'app_url_local' => 'APP_URL zeigt auf eine lokale Adresse; in der Produktion muss es die echte Domain sein.',
            'proxy_untrusted' => 'Anfragen tragen Proxy-Header, aber TRUSTED_PROXIES ist leer; die Ratenbegrenzung behandelt alle Clients als eine Adresse.',
            'clock_skew' => 'Die Serveruhr weicht um :detail s von der externen Quelle ab; ERP-Clients könnten Antworten ablehnen.',
            'clock_database_skew' => 'Die Anwendungsuhr weicht um :detail s von der Datenbankuhr ab.',
            'clock_source_unreachable' => 'Die externe Zeitquelle war nicht erreichbar.',
        ],
    ],
    'reencrypt' => [
        'checked' => 'Geprüft: :count Lizenzschlüssel sind entschlüsselbar und konsistent (nichts wurde geschrieben).',
        'done' => ':count Lizenzschlüssel neu verschlüsselt.',
        'failed' => ':count Datensätze, die sich nicht entschlüsseln ließen oder deren Prüfsumme nicht passte, blieben unverändert. Stellen Sie sicher, dass der alte APP_KEY in APP_PREVIOUS_KEYS steht.',
    ],
];
