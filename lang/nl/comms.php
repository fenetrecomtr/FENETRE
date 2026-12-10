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

    /* SMS sürücü hataları (`SmsFailure`): kayda dil-nötr kod yazılır, panelde bu metinlerle okunur. */
    'sms_failures' => [
        'connection' => 'Verbindingsfout met :provider: :detail',
        'rejected' => ':provider heeft het bericht geweigerd (code :code).',
        'temporary' => ':provider meldde een tijdelijke fout (code :code).',
        'missing_setting' => ':provider: :setting is niet ingesteld.',
        'settings' => [
            'account_sid' => 'Account-SID',
            'password' => 'Wachtwoord / Auth Token',
            'from' => 'Afzender (nummer of Messaging Service SID)',
            'usercode' => 'Gebruikerscode',
            'header' => 'Berichtkop',
        ],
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
        'bounce_hard' => 'Definitief teruggestuurd',
        'bounce_soft' => 'Herhaaldelijk tijdelijk teruggestuurd',
        'complaint' => 'Klacht',
        'invalid' => 'Ongeldig adres',
        'unsubscribe' => 'Afgemeld',
        'manual' => 'Handmatig toegevoegd',
    ],

    'mail' => [
        'greeting' => 'Hallo :name,',
        'greeting_anonymous' => 'Hallo,',
        'footer' => 'Dit bericht is automatisch verzonden vanwege een handeling die verband houdt met uw :brand-account.',
        'link_redacted' => 'Voor uw veiligheid wordt de link niet in dit overzicht bewaard; gebruik de link in uw e-mail.',
        'unsubscribe' => 'E-mailvoorkeuren beheren of uitschrijven',
    ],

    /* Şablon yer tutucusu `{{ days:yol }}`: gün sayısı alıcı dilinde tekil/çoğul olarak yazılır (Almanca: "in 5 Tagen" kalıbı, yani yönelme hâli). */
    'units' => [
        'days' => '{1} :count dag|[2,*] :count dagen',
    ],

];
