<?php

/*
| Destek: gelen e-posta hattı ve ERP ucu metinleri.
*/

return [
    'empty_body' => '(Der Nachrichtentext ist leer)',
    'no_subject' => '(Kein Betreff)',
    'erp_errors' => [
        'https_required' => 'Dieser Endpunkt ist nur über HTTPS erreichbar.',
        'malformed_json' => 'Der Anfragekörper muss ein gültiges JSON-Objekt sein.',
        'payload_too_large' => 'Der Anfragekörper überschreitet die zulässige Größe.',
        'unsupported_media_type' => 'Die Anfrage muss als JSON gesendet werden (Content-Type: application/json).',
        'validation_failed' => 'Einige Felder der Anfrage sind ungültig.',
        'license_not_entitled' => 'Diese Lizenz berechtigt nicht zum Support-Zugriff.',
        'request_rejected' => 'Die Anfrage konnte nicht angenommen werden.',
        'unavailable' => 'Der Support ist vorübergehend nicht verfügbar. Bitte versuchen Sie es später erneut.',
        'ticket_not_found' => 'Ticket nicht gefunden.',
        'rate_limited' => 'Zu viele Anfragen. Bitte versuchen Sie es später erneut.',
    ],
    'notes' => [
        'unverified_sender' => 'Diese Nachricht sah wie eine Antwort auf Ticket :ticket_no aus, der Absender konnte jedoch nicht als Anfragesteller oder Beobachter dieses Tickets bestätigt werden. Sie wurde als neues Ticket angelegt; führen Sie sie bei Bedarf manuell zusammen.',
        'attachments_rejected' => 'Einige Anhänge haben die Sicherheitsprüfung nicht bestanden und wurden nicht gespeichert:',
        'attachment_line' => '- :name (:reason)',
        'erp_diagnostics' => 'ERP-Diagnose:',
    ],
    'attachment_reasons' => [
        'too_many' => 'Höchstzahl der Anhänge überschritten',
        'total_too_large' => 'Gesamtgröße der Anhänge überschritten',
        'empty' => 'Datei ist leer',
        'too_large' => 'Datei ist zu groß',
        'blocked_extension' => 'ausführbarer oder unsicherer Dateityp',
        'extension_not_allowed' => 'Dateityp nicht zugelassen',
        'mime_mismatch' => 'Dateiinhalt passt nicht zur Dateiendung',
        'suspicious_content' => 'verdächtiger Inhalt',
        'storage_failed' => 'Datei konnte nicht gespeichert werden',
    ],
    'commands' => [
        'imap_disabled' => 'Das IMAP-Abrufen ist deaktiviert.',
        'polled' => ':count Nachricht verarbeitet.|:count Nachrichten verarbeitet.',
        'queued' => ':count Postfach für den Abruf eingereiht.|:count Postfächer für den Abruf eingereiht.',
    ],
    'alerts' => [
        'mailbox_disabled' => [
            'title' => 'Postfach deaktiviert',
            'body' => 'Das Postfach :mailbox wurde nach wiederholten Fehlern deaktiviert; eingehende E-Mails werden nicht mehr gelesen. Letzter Fehler: :error',
        ],
        'mailbox_reset' => [
            'title' => 'Postfach-Prüfpunkt zurückgesetzt',
            'body' => 'Die UIDVALIDITY des Ordners in :mailbox hat sich geändert; das Postfach wird von vorn gelesen, bereits verarbeitete Nachrichten werden als Duplikate übersprungen.',
        ],
        'inbound_flood' => [
            'title' => 'Limit für eingehende E-Mail-Flut überschritten',
            'body' => 'Nachrichten von :sender an :mailbox werden wegen des Flut-Limits ignoriert. Die Adresse wird möglicherweise gefälscht.',
        ],
    ],
];
