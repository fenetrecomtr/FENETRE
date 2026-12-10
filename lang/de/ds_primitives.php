<?php

/*
| Temel bileşen metinleri (alan hatası, çip, avatar, ek dosya, dosya yükleme, karakter sayacı, fiyat, zorunlu alan notu, sayı artırıcı).
| Başlık ve düğme etiketleri tr ve en'de Başlık Büyük Harf kuralıyla yazılır; de, fr ve nl kendi yazım kuralındadır.
*/

return [
    'error_prefix' => 'Fehler:',
    'chip_remove' => ':label entfernen',
    'avatar_unknown' => 'Benutzer',
    'avatar_more' => ':count weitere',
    'error_summary_title' => 'Einige Felder in diesem Formular müssen korrigiert werden.',
    'captcha_load_error' => 'Die Sicherheitsprüfung konnte nicht geladen werden. Prüfen Sie Ihre Verbindung und Ihren Inhaltsblocker und laden Sie die Seite neu.',
    'attachments' => 'Anhänge',
    'attachment_remove' => 'Anhang entfernen: :name',
    'attachment_nth' => ':name (Datei :position)',
    'attachment_status' => [
        'uploading' => 'Wird hochgeladen',
        'error' => 'Hochladen fehlgeschlagen',
    ],
    'upload' => [
        'uploading' => 'Wird hochgeladen: :percent %',
        'done' => 'Die Dateien wurden hochgeladen.',
        'failed' => 'Die Datei konnte nicht hochgeladen werden. Prüfen Sie Dateityp und Größe und versuchen Sie es erneut.',
        'choose' => 'Datei auswählen',
        'choose_many' => 'Dateien auswählen',
        'drop' => 'oder Dateien hierher ziehen',
        'rejected' => 'Diese Dateien wurden nicht akzeptiert (Typ oder Anzahl): :names',
        'progress' => 'Fortschritt des Hochladens',
    ],
    'characters' => [
        'truncated' => 'Der Text wurde auf das Limit gekürzt.',
        'limit' => 'Höchstens :max Zeichen.',
        'remaining' => 'Verbleibende Zeichen: :count',
    ],
    'price_was' => 'Vorheriger Preis:',
    'required_note' => 'Mit * gekennzeichnete Felder sind Pflichtfelder.',
    'stepper' => [
        'decrease' => 'Verringern',
        'increase' => 'Erhöhen',
    ],
    'password' => [
        'show' => 'Passwort anzeigen',
        'caps_lock' => 'Die Feststelltaste ist aktiviert.',
    ],
];
