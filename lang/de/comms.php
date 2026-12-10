<?php

/*
| İletişim katmanı arayüz metinleri: kanal, durum, kategori, ciddiyet, kitle ve karar gerekçeleri; e-posta düzeni metinleri.
*/

return [

    'channels' => [
        'database' => 'Benachrichtigung im Panel',
        'broadcast' => 'Live-Benachrichtigung',
        'mail' => 'E-Mail',
        'sms' => 'SMS',
    ],

    'statuses' => [
        'queued' => 'In Warteschlange',
        'sending' => 'Wird gesendet',
        'sent' => 'Gesendet',
        'delivered' => 'Zugestellt',
        'failed' => 'Fehlgeschlagen',
        'bounced' => 'Zurückgewiesen',
        'complained' => 'Beschwerde',
        'suppressed' => 'Gesperrt',
        'cancelled' => 'Abgebrochen',
    ],

    'event_types' => [
        'queued' => 'In Warteschlange gestellt',
        'sending' => 'Versand gestartet',
        'sent' => 'Gesendet',
        'deferred' => 'Zurückgestellt',
        'delivered' => 'Zugestellt',
        'failed' => 'Fehlgeschlagen',
        'bounced_soft' => 'Vorübergehend zurückgewiesen',
        'bounced_hard' => 'Dauerhaft zurückgewiesen',
        'complained' => 'Beschwerde',
        'suppressed' => 'Gesperrt',
        'retry_scheduled' => 'Wiederholung geplant',
        'webhook_received' => 'Anbieter-Benachrichtigung empfangen',
    ],

    'categories' => [
        'security' => 'Sicherheit',
        'account' => 'Konto',
        'billing' => 'Abrechnung',
        'product' => 'Produkt',
        'marketing' => 'Marketing',
        'operations' => 'Betrieb',
    ],

    /* SMS sürücü hataları (`SmsFailure`): kayda dil-nötr kod yazılır, panelde bu metinlerle okunur. */
    'sms_failures' => [
        'connection' => ':provider-Verbindungsfehler: :detail',
        'rejected' => ':provider hat die Nachricht abgelehnt (Code :code).',
        'temporary' => ':provider meldete einen vorübergehenden Fehler (Code :code).',
        'missing_setting' => ':provider: :setting ist nicht festgelegt.',
        'settings' => [
            'account_sid' => 'Konto-SID',
            'password' => 'Passwort / Auth-Token',
            'from' => 'Absender (Nummer oder Messaging-Service-SID)',
            'usercode' => 'Benutzercode',
            'header' => 'Nachrichtenkopf',
        ],
    ],

    'severities' => [
        'info' => 'Information',
        'notice' => 'Hinweis',
        'warning' => 'Warnung',
        'critical' => 'Kritisch',
    ],

    'audiences' => [
        'staff' => 'Administratoren',
        'customer' => 'Kunde',
        'contact' => 'Kontaktperson',
        'user' => 'Betroffener Benutzer',
    ],

    'suppression_reasons' => [
        'bounce_hard' => 'Dauerhafte Zurückweisung',
        'bounce_soft' => 'Wiederholte vorübergehende Zurückweisung',
        'complaint' => 'Beschwerde',
        'invalid' => 'Ungültige Adresse',
        'unsubscribe' => 'Abgemeldet',
        'manual' => 'Manuell hinzugefügt',
    ],

    'mail' => [
        'greeting' => 'Hallo :name,',
        'greeting_anonymous' => 'Hallo,',
        'footer' => 'Diese Nachricht wurde automatisch aufgrund einer Aktion im Zusammenhang mit Ihrem :brand-Konto versendet.',
        'link_redacted' => 'Zu Ihrer Sicherheit wird der Link in diesem Eintrag nicht gespeichert; verwenden Sie den Link in Ihrer E-Mail.',
        'unsubscribe' => 'E-Mail-Einstellungen verwalten oder abbestellen',
    ],

    /* Şablon yer tutucusu `{{ days:yol }}`: gün sayısı alıcı dilinde tekil/çoğul olarak yazılır (Almanca: "in 5 Tagen" kalıbı, yani yönelme hâli). */
    'units' => [
        'days' => '{1} :count Tag|[2,*] :count Tagen',
    ],

];
