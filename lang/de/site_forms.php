<?php

/*
| Genel site formları (iletişim ve demo talebi): form başlıkları, düğmeler, teşekkür metinleri, bildirimler, rıza satırı ve
| iletişim bilgileri kartı etiketleri. Alan etiketleri ve doğrulama iletileri `site_ui.forms` altındadır.
| Panelde yazılan blok metinleri (başlık, giriş, teşekkür) veritabanındadır; buradakiler yalnız varsayılanlardır.
*/

return [
    'forms' => [
        'contact' => [
            'title' => 'Kontaktformular',
            'submit' => 'Nachricht senden',
            'thanks_title' => 'Nachricht erhalten',
            'thanks_text' => 'Ihre Nachricht ist bei uns eingegangen. Wir melden uns in Kürze bei Ihnen.',
        ],
        'demo_request' => [
            'title' => 'Demo-Anfrage',
            'submit' => 'Demo anfordern',
            'thanks_title' => 'Demo-Anfrage erhalten',
            'thanks_text' => 'Wir haben Ihre Anfrage erhalten. Unser Team meldet sich bei Ihnen, um die Demo zu vereinbaren.',
        ],
    ],
    'notices' => [
        'invalid' => 'Das Formular enthält fehlende oder fehlerhafte Angaben. Bitte korrigieren Sie die markierten Felder und senden Sie das Formular erneut ab.',
        'resubmit' => 'Die Sicherheitsprüfung konnte nicht abgeschlossen werden. Ihre Eingaben wurden beibehalten; bitte senden Sie das Formular erneut ab.',
    ],
    'consent' => [
        'label' => 'Ich willige in die Verarbeitung meiner personenbezogenen Daten gemäß der :policy ein.',
        'policy' => 'Datenschutzerklärung',
        'plain' => 'Ich willige in die Verarbeitung meiner personenbezogenen Daten ein.',
    ],
    'trap' => 'Dieses Feld bitte leer lassen',
    'captcha' => [
        'noscript' => 'Die Bot-Prüfung erfordert JavaScript. Aktivieren Sie JavaScript, um das Formular abzusenden.',
    ],
    'contact' => [
        'title' => 'Kontaktdaten',
        'description' => 'Erreichen Sie uns per Telefon, WhatsApp oder E-Mail oder besuchen Sie uns unter unserer Adresse.',
        'phone' => 'Telefon',
        'whatsapp' => 'WhatsApp',
        'email' => 'E-Mail',
        'live_support' => 'Live-Support',
        'live_support_action' => 'Chat starten',
        'address' => 'Adresse',
        'directions' => 'Route planen',
        'hours' => 'Öffnungszeiten',
        'closed' => 'Geschlossen',
    ],
    'thanks' => [
        'home' => 'Zur Startseite',
    ],
];
