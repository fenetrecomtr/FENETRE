<?php

/*
| Genel site formları (iletişim ve demo talebi): form başlıkları, düğmeler, teşekkür metinleri, bildirimler, rıza satırı ve
| iletişim bilgileri kartı etiketleri. Alan etiketleri ve doğrulama iletileri `site_ui.forms` altındadır.
| Panelde yazılan blok metinleri (başlık, giriş, teşekkür) veritabanındadır; buradakiler yalnız varsayılanlardır.
*/

return [
    'forms' => [
        'contact' => [
            'title' => 'Contactformulier',
            'submit' => 'Bericht verzenden',
            'thanks_title' => 'Bericht ontvangen',
            'thanks_text' => 'Uw bericht is bij ons binnengekomen. Wij nemen zo spoedig mogelijk contact met u op.',
        ],
        'demo_request' => [
            'title' => 'Demo-aanvraag',
            'submit' => 'Demo aanvragen',
            'thanks_title' => 'Demo-aanvraag ontvangen',
            'thanks_text' => 'Wij hebben uw aanvraag ontvangen. Ons team neemt contact met u op om de demo in te plannen.',
        ],
    ],
    'notices' => [
        'invalid' => 'Het formulier bevat ontbrekende of onjuiste velden. Verbeter de gemarkeerde velden en verzend het formulier opnieuw.',
        'resubmit' => 'De beveiligingscontrole kon niet worden voltooid. Uw gegevens zijn bewaard; verzend het formulier opnieuw.',
    ],
    'consent' => [
        'label' => 'Ik ga akkoord met de verwerking van mijn persoonsgegevens in overeenstemming met het :policy.',
        'policy' => 'privacybeleid',
        'plain' => 'Ik ga akkoord met de verwerking van mijn persoonsgegevens.',
    ],
    'trap' => 'Laat dit veld leeg',
    'captcha' => [
        'noscript' => 'De botcontrole vereist JavaScript. Schakel JavaScript in om het formulier te verzenden.',
    ],
    'contact' => [
        'title' => 'Contactgegevens',
        'description' => 'Neem contact met ons op via telefoon, WhatsApp of e-mail, of kom langs op ons adres.',
        'phone' => 'Telefoon',
        'whatsapp' => 'WhatsApp',
        'email' => 'E-mail',
        'live_support' => 'Livesupport',
        'live_support_action' => 'Chat starten',
        'address' => 'Adres',
        'directions' => 'Routebeschrijving',
        'hours' => 'Openingstijden',
        'closed' => 'Gesloten',
    ],
    'thanks' => [
        'home' => 'Terug naar de startpagina',
    ],
];
