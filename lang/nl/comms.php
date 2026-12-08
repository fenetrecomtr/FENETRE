<?php

/*
| İletişim katmanı arayüz metinleri: kanal, durum, kategori, ciddiyet, kitle ve karar gerekçeleri; e-posta düzeni metinleri.
*/

return [

    'channels' => [
        'database' => 'Melding in het paneel',
        'broadcast' => 'Livemelding',
        'mail' => 'E-mail',
        'sms' => 'Sms',
    ],

    'statuses' => [
        'queued' => 'In wachtrij',
        'sending' => 'Wordt verzonden',
        'sent' => 'Verzonden',
        'delivered' => 'Bezorgd',
        'failed' => 'Mislukt',
        'bounced' => 'Teruggestuurd',
        'complained' => 'Klacht',
        'suppressed' => 'Onderdrukt',
        'cancelled' => 'Geannuleerd',
    ],

    'event_types' => [
        'queued' => 'In wachtrij geplaatst',
        'sending' => 'Verzending gestart',
        'sent' => 'Verzonden',
        'deferred' => 'Uitgesteld',
        'delivered' => 'Bezorgd',
        'failed' => 'Mislukt',
        'bounced_soft' => 'Tijdelijk teruggestuurd',
        'bounced_hard' => 'Definitief teruggestuurd',
        'complained' => 'Klacht',
        'suppressed' => 'Onderdrukt',
        'retry_scheduled' => 'Nieuwe poging gepland',
        'webhook_received' => 'Melding van provider ontvangen',
    ],

    'categories' => [
        'security' => 'Beveiliging',
        'account' => 'Account',
        'billing' => 'Facturatie',
        'product' => 'Product',
        'marketing' => 'Marketing',
        'operations' => 'Operatie',
    ],

    'severities' => [
        'info' => 'Informatie',
        'notice' => 'Mededeling',
        'warning' => 'Waarschuwing',
        'critical' => 'Kritiek',
    ],

    'audiences' => [
        'staff' => 'Beheerders',
        'customer' => 'Klant',
        'contact' => 'Contactpersoon',
        'user' => 'Betrokken gebruiker',
    ],

    'suppression_reasons' => [
        'bounce_hard' => 'Definitieve terugkaatsing',
        'bounce_soft' => 'Herhaalde tijdelijke bounce',
        'complaint' => 'Klacht',
        'invalid' => 'Ongeldig adres',
        'unsubscribe' => 'Afgemeld',
        'manual' => 'Handmatig toegevoegd',
    ],

    'decision_reasons' => [
        'allowed' => 'Toegestaan',
        'forced_critical' => 'Kritieke gebeurtenis: voorkeuren genegeerd',
        'rule_disabled' => 'Uitgeschakeld in de meldingsregels',
        'user_disabled' => 'Uitgeschakeld in de gebruikersvoorkeuren',
        'permission_missing' => 'De ontvanger heeft geen toestemming voor deze gebeurtenis',
        'no_address' => 'De ontvanger heeft geen adres voor dit kanaal',
        'suppressed' => 'Het adres staat op de blokkeerlijst',
        'unsubscribed' => 'De ontvanger heeft zich afgemeld voor deze categorie',
        'digested' => 'Opgenomen in het dagelijkse overzicht',
        'opt_in_missing' => 'De toestemming van de ontvanger ontbreekt',
        'inactive_recipient' => 'De ontvanger is niet actief',
        'template_inactive' => 'De sjabloon is uitgeschakeld',
        'channel_unsupported' => 'Het kanaal is niet beschikbaar voor deze ontvanger',
    ],

    'mail' => [
        'greeting' => 'Hallo :name,',
        'greeting_anonymous' => 'Hallo,',
        'footer' => 'Dit bericht is automatisch verzonden vanwege een handeling die verband houdt met uw :brand-account.',
        'link_redacted' => 'Voor uw veiligheid wordt de link niet in dit overzicht bewaard; gebruik de link in uw e-mail.',
        'unsubscribe' => 'E-mailvoorkeuren beheren of uitschrijven',
    ],

];
