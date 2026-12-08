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
        'suppressed' => 'Unterdrückt',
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
        'suppressed' => 'Unterdrückt',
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
        'bounce_soft' => 'Wiederholter vorübergehender Rückläufer',
        'complaint' => 'Beschwerde',
        'invalid' => 'Ungültige Adresse',
        'unsubscribe' => 'Abgemeldet',
        'manual' => 'Manuell hinzugefügt',
    ],

    'decision_reasons' => [
        'allowed' => 'Erlaubt',
        'forced_critical' => 'Kritisches Ereignis: Einstellungen übergangen',
        'rule_disabled' => 'In den Benachrichtigungsregeln deaktiviert',
        'user_disabled' => 'In den Benutzereinstellungen deaktiviert',
        'permission_missing' => 'Dem Empfänger fehlt die Berechtigung für dieses Ereignis',
        'no_address' => 'Der Empfänger hat für diesen Kanal keine Adresse',
        'suppressed' => 'Die Adresse steht auf der Sperrliste',
        'unsubscribed' => 'Der Empfänger hat sich von dieser Kategorie abgemeldet',
        'digested' => 'In die tägliche Zusammenfassung aufgenommen',
        'opt_in_missing' => 'Die Einwilligung des Empfängers fehlt',
        'inactive_recipient' => 'Der Empfänger ist nicht aktiv',
        'template_inactive' => 'Die Vorlage ist deaktiviert',
        'channel_unsupported' => 'Der Kanal steht für diesen Empfänger nicht zur Verfügung',
    ],

    'mail' => [
        'greeting' => 'Hallo :name,',
        'greeting_anonymous' => 'Guten Tag,',
        'footer' => 'Diese Nachricht wurde automatisch aufgrund einer Aktion im Zusammenhang mit Ihrem :brand-Konto versendet.',
        'link_redacted' => 'Zu Ihrer Sicherheit wird der Link in diesem Eintrag nicht gespeichert; verwenden Sie den Link in Ihrer E-Mail.',
        'unsubscribe' => 'E-Mail-Einstellungen verwalten oder abbestellen',
    ],

];
