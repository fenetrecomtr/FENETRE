<?php

/*
| Genel API, webhook ve geliştirici paneli metinleri (API hata gövdeleri dahil).
*/

return [
    'scopes' => [
        'api:access' => 'API-Zugriff (erforderlicher Basis-Scope)',
        'customers:read' => 'Kunden lesen',
        'licenses:read' => 'Lizenzen lesen',
        'tickets:read' => 'Support-Tickets lesen',
        'tickets:reply' => 'Support-Tickets beantworten',
        'payments:read' => 'Zahlungen lesen',
    ],
    'actions' => [
        'copy' => 'Kopieren',
        'close' => 'Schließen',
    ],
    'tags' => [
        'meta' => 'Dienststatus und Token-Informationen',
        'customers' => 'Kundendatensätze',
        'licenses' => 'Lizenzdatensätze (Lizenzschlüssel werden nie ausgegeben)',
        'tickets' => 'Support-Tickets und Antworten',
        'payments' => 'Zahlungsdatensätze',
    ],
    'openapi' => [
        'description' => 'Öffentliche REST-API des Verwaltungsbereichs. Die Authentifizierung erfolgt über ein persönliches Zugriffstoken, das als Bearer-Token gesendet wird.',
        'security' => 'Im Verwaltungsbereich erstelltes persönliches Zugriffstoken. Die wirksame Berechtigung ist der Schnittpunkt aus Token-Scope und den aktuellen Rollenberechtigungen des Inhabers.',
        'ok' => 'Erfolgreiche Antwort.',
        'unauthenticated' => 'Token fehlt, ist ungültig, abgelaufen oder widerrufen.',
        'forbidden' => 'Dem Token fehlt der erforderliche Scope, oder die Anfrage ist nicht erlaubt.',
        'validation_failed' => 'Die Anfrage hat die Validierung nicht bestanden.',
        'rate_limited' => 'Zu viele Anfragen. Versuchen Sie es nach der im Header Retry-After genannten Zeit erneut.',
    ],
    'problems' => [
        'validation_failed' => [
            'title' => 'Validierung fehlgeschlagen',
            'detail' => 'Die Anfrage enthält ungültige Daten.',
        ],
        'forbidden' => [
            'title' => 'Verboten',
            'detail' => 'Sie sind nicht berechtigt, diese Aktion auszuführen.',
        ],
        'not_found' => [
            'title' => 'Nicht gefunden',
            'detail' => 'Die angeforderte Ressource existiert nicht.',
        ],
        'rate_limited' => [
            'title' => 'Zu viele Anfragen',
            'detail' => 'Das Anfragelimit wurde überschritten. Bitte versuchen Sie es später erneut.',
        ],
        'unauthenticated' => [
            'title' => 'Nicht authentifiziert',
            'detail' => 'Ein gültiges Zugriffstoken ist erforderlich.',
        ],
        'method_not_allowed' => [
            'title' => 'Methode nicht erlaubt',
            'detail' => 'Diese HTTP-Methode wird von diesem Endpunkt nicht unterstützt.',
        ],
        'server_error' => [
            'title' => 'Serverfehler',
            'detail' => 'Die Anfrage konnte nicht verarbeitet werden. Geben Sie bei einer Support-Anfrage die Anfrage-ID an.',
        ],
        'bad_request' => [
            'title' => 'Ungültige Anfrage',
            'detail' => 'Die Anfrage konnte nicht verstanden werden.',
        ],
        'api_disabled' => [
            'title' => 'API deaktiviert',
            'detail' => 'Die API ist derzeit deaktiviert.',
        ],
        'ip_not_allowed' => [
            'title' => 'IP-Adresse nicht erlaubt',
            'detail' => 'Dieses Token kann von Ihrer IP-Adresse aus nicht verwendet werden.',
        ],
        'insufficient_scope' => [
            'title' => 'Unzureichender Scope',
            'detail' => 'Dem Token fehlt der für diesen Endpunkt erforderliche Scope.',
            'detail_with_scope' => 'Dem Token fehlt der erforderliche Scope: :scope.',
        ],
        'idempotency_key_invalid' => [
            'title' => 'Ungültiger Idempotenzschlüssel',
            'detail' => 'Der Header Idempotency-Key muss aus 1 bis 255 druckbaren ASCII-Zeichen bestehen.',
        ],
        'idempotency_in_progress' => [
            'title' => 'Anfrage wird verarbeitet',
            'detail' => 'Eine Anfrage mit diesem Idempotenzschlüssel wird noch verarbeitet.',
        ],
        'idempotency_key_reused' => [
            'title' => 'Idempotenzschlüssel erneut verwendet',
            'detail' => 'Dieser Idempotenzschlüssel wurde bereits mit einer anderen Anfrage verwendet.',
        ],
        'ticket_not_writable' => [
            'title' => 'Ticket nicht beschreibbar',
            'detail' => 'Das Ticket kann in seinem aktuellen Status diese Antwort nicht aufnehmen.',
        ],
    ],
    'tokens' => [
        'model' => 'API-Token',
        'plural' => 'API-Tokens',
        'never_used' => 'Nie verwendet',
        'fields' => [
            'name' => 'Name',
            'description' => 'Beschreibung',
            'owner' => 'Inhaber',
            'days' => 'Laufzeit (Tage)',
            'days_help' => 'Zwischen 1 und :max Tagen.',
            'scopes' => 'Token-Scopes',
            'scopes_help' => 'Es werden nur Scopes angezeigt, die die Rolle des Inhabers erlaubt.',
            'ip_allowlist' => 'Erlaubte IP-Adressen',
            'ip_allowlist_help' => 'Optional. IP-Adressen oder CIDR-Bereiche; leer lassen für keine Einschränkung.',
            'ip_allowlist_required' => 'Erforderlich. IP-Adressen oder CIDR-Bereiche.',
            'ip_invalid' => 'Geben Sie eine gültige IP-Adresse oder einen gültigen CIDR-Bereich ein.',
            'expires_at' => 'Läuft ab',
            'last_used' => 'Zuletzt verwendet',
            'status' => 'Status',
        ],
        'status' => [
            'active' => 'Aktiv',
            'revoked' => 'Widerrufen',
            'expired' => 'Abgelaufen',
        ],
        'actions' => [
            'create' => 'API-Token erstellen',
            'usage' => 'Nutzung',
            'renew' => 'Erneuern',
            'revoke' => 'Widerrufen',
        ],
        'created' => [
            'title' => 'Token erstellt',
            'body' => 'Kopieren Sie dieses Token jetzt. Es wird nur einmal angezeigt und kann später nicht mehr abgerufen werden.',
        ],
        'renew' => [
            'heading' => 'Token erneuern',
            'description' => 'Es wird ein neues Token mit denselben Einstellungen erstellt. Das alte Token funktioniert nach :hours Stunden nicht mehr.',
        ],
        'revoke' => [
            'heading' => 'Token widerrufen',
            'description' => 'Das Token funktioniert sofort nicht mehr. Dies kann nicht rückgängig gemacht werden.',
            'done' => 'Token widerrufen.',
        ],
        'usage' => [
            'heading' => 'Nutzung von „:name“',
            'summary' => 'Letzte 30 Tage: :requests Anfragen, :errors Fehler, :limited durch das Limit gebremst.',
        ],
        'errors' => [
            'lifetime' => 'Die Laufzeit muss zwischen 1 und :max Tagen liegen.',
            'allowlist_required' => 'Für neue Tokens ist eine IP-Zulassungsliste erforderlich.',
            'owner_missing' => 'Der Inhaber des Tokens existiert nicht mehr.',
            'not_renewable' => 'Nur ein aktives Token kann erneuert werden; erstellen Sie für ein widerrufenes oder abgelaufenes Token ein neues.',
            'unknown_scope' => 'Unbekannter Scope: :scope.',
            'scope_not_granted' => 'Der Inhaber des Tokens darf diesen Scope nicht verwenden: :scope.',
        ],
    ],
    'webhooks' => [
        'model' => 'Webhook-Endpunkt',
        'plural' => 'Webhook-Endpunkte',
        'test_queued' => 'Testereignis eingereiht.',
        'fields' => [
            'name' => 'Name',
            'url' => 'URL',
            'url_help' => 'Muss eine öffentliche HTTPS-Adresse sein. Private und interne Adressen werden blockiert.',
            'description' => 'Beschreibung',
            'events' => 'Ereignisse',
            'events_count' => 'Ereignisse',
            'status' => 'Status',
            'last_success' => 'Letzter Erfolg',
            'last_failure' => 'Letzter Fehler',
            'consecutive_failures' => 'Aufeinanderfolgende Fehler',
        ],
        'status' => [
            'active' => 'Aktiv',
            'disabled' => 'Deaktiviert',
            'auto_disabled' => 'Automatisch deaktiviert',
        ],
        'actions' => [
            'create' => 'Webhook-Endpunkt erstellen',
            'test' => 'Testereignis senden',
            'enable' => 'Aktivieren',
            'disable' => 'Deaktivieren',
            'rotate' => 'Geheimen Schlüssel erneuern',
        ],
        'rotate' => [
            'heading' => 'Geheimen Schlüssel erneuern',
            'description' => 'Es wird ein neuer geheimer Schlüssel erzeugt. Der alte Schlüssel bleibt noch :hours Stunden gültig, damit Empfänger ohne Ausfall umstellen können.',
        ],
        'secret' => [
            'title' => 'Signaturschlüssel',
            'body' => 'Kopieren Sie diesen geheimen Schlüssel jetzt. Er wird nur einmal angezeigt und kann später nicht mehr abgerufen werden.',
        ],
        'errors' => [
            'limit' => 'Die Höchstzahl von :max Webhook-Endpunkten ist erreicht.',
            'payload_expired' => 'Die Nutzdaten dieser Zustellung sind abgelaufen und können nicht mehr erneut gesendet werden.',
        ],
        'url_errors' => [
            'malformed' => 'Die URL ist fehlerhaft.',
            'userinfo' => 'Die URL darf keine Zugangsdaten enthalten.',
            'scheme' => 'Die URL muss HTTPS verwenden.',
            'port' => 'Dieser Port ist nicht erlaubt.',
            'unresolvable' => 'Der Hostname konnte nicht aufgelöst werden.',
            'private_address' => 'Die URL verweist auf eine private oder interne Adresse.',
        ],
        'events' => [
            'license' => [
                'issued' => 'Lizenz ausgestellt',
                'activated' => 'Lizenz aktiviert',
                'expiring' => 'Lizenz läuft bald ab',
                'expired' => 'Lizenz abgelaufen',
                'suspended' => 'Lizenz gesperrt',
                'revoked' => 'Lizenz widerrufen',
                'module_granted' => 'Lizenzmodul freigegeben',
            ],
            'release' => [
                'published' => 'Version veröffentlicht',
            ],
            'payment' => [
                'succeeded' => 'Zahlung erfolgreich',
                'failed' => 'Zahlung fehlgeschlagen',
                'refunded' => 'Zahlung erstattet',
            ],
            'subscription' => [
                'renewed' => 'Abonnement verlängert',
                'renewal_failed' => 'Abonnementverlängerung fehlgeschlagen',
                'cancelled' => 'Abonnement gekündigt',
            ],
            'billing' => [
                'invoice_issued' => 'Rechnung ausgestellt',
                'invoice_overdue' => 'Rechnung überfällig',
            ],
            'support' => [
                'ticket_created' => 'Support-Ticket erstellt',
                'ticket_replied_customer' => 'Kunde hat auf Ticket geantwortet',
            ],
            'webhook' => [
                'test' => 'Testereignis',
            ],
        ],
    ],
    'deliveries' => [
        'model' => 'Webhook-Zustellung',
        'plural' => 'Webhook-Zustellungen',
        'fields' => [
            'created_at' => 'Zeit',
            'endpoint' => 'Endpunkt',
            'event' => 'Ereignis',
            'attempt' => 'Versuch',
            'status' => 'Status',
            'response_status' => 'HTTP-Status',
            'duration' => 'Dauer',
        ],
        'status' => [
            'pending' => 'Ausstehend',
            'retrying' => 'Wiederholung läuft',
            'succeeded' => 'Erfolgreich',
            'failed' => 'Fehlgeschlagen',
            'abandoned' => 'Aufgegeben',
        ],
        'actions' => [
            'response' => 'Antwort anzeigen',
            'replay' => 'Erneut senden',
        ],
        'response' => [
            'heading' => 'Antwort des Empfängers',
            'empty' => 'Es wurde keine Antwort empfangen.',
        ],
        'replay' => [
            'heading' => 'Zustellung erneut senden',
            'description' => 'Die Zustellung wird mit derselben Ereignis-ID als neuer Zustellungsdatensatz erneut gesendet.',
            'done' => 'Zustellung zum erneuten Senden eingereiht.',
        ],
    ],
    'overview' => [
        'navigation' => 'API-Übersicht',
        'title' => 'API-Übersicht',
        'download' => 'OpenAPI-Dokument herunterladen',
        'columns' => [
            'scope' => 'Bereich',
            'description' => 'Beschreibung',
            'method' => 'Methode',
            'path' => 'Pfad',
            'required_scope' => 'Erforderlicher Bereich',
            'summary' => 'Zusammenfassung',
        ],
        'sections' => [
            'base' => 'Basisadresse',
            'scopes' => 'Token-Scopes',
            'endpoints' => 'Endpunkte',
        ],
    ],
    'console' => [
        'openapi_written' => 'OpenAPI-Dokument geschrieben: :path',
        'prune_done' => ':logs API-Protokolleinträge bereinigt und :payloads Webhook-Nutzdaten gelöscht.',
        'recover_done' => ':count Zustellung wurde erneut eingereiht.|:count Zustellungen wurden erneut eingereiht.',
    ],

    'settings' => [
        'navigation' => 'API-Einstellungen',
        'title' => 'API-Einstellungen',
        'intro' => 'Ein leeres Feld verwendet den Umgebungswert (.env); ein ausgefülltes Feld überschreibt ihn. Sicherheitsschlüssel und SSRF-Regeln lassen sich nicht über das Panel ändern.',
        'environment_default' => 'Umgebungsstandard',
        'on' => 'Ein',
        'off' => 'Aus',
        'sections' => [
            'access' => 'Zugriff und Limits',
            'webhooks' => 'Ausgehende Webhooks',
        ],
        'fields' => [
            'enabled' => 'API-Status',
            'require_ip_allowlist' => 'IP-Zulassungsliste erforderlich',
            'token_default_days' => 'Standard-Token-Laufzeit (Tage)',
            'token_max_days' => 'Maximale Token-Laufzeit (Tage)',
            'rate_limit_per_minute' => 'Anfragen pro Minute (je Token)',
            'webhooks_enabled' => 'Webhook-Status',
            'webhooks_max_endpoints' => 'Maximale Webhook-Endpunkte',
        ],
    ],
];
