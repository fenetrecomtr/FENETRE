<?php

/*
| Genel site formları: alan etiketleri, doğrulama ve hata iletileri. İçerik (sayfa/yazı) çevirileri veritabanındadır.
*/

return [
    'forms' => [
        'fields' => [
            'name' => 'Vor- und Nachname',
            'email' => 'E-Mail-Adresse',
            'phone' => 'Telefon',
            'company' => 'Unternehmen',
            'subject' => 'Betreff',
            'message' => 'Ihre Nachricht',
            'consent' => 'Einwilligung',
        ],
        'errors' => [
            'token' => 'Das Formular ist abgelaufen oder konnte nicht überprüft werden. Bitte laden Sie die Seite neu und versuchen Sie es erneut.',
            'captcha' => 'Die Bot-Prüfung ist fehlgeschlagen. Bitte laden Sie die Seite neu und versuchen Sie es erneut.',
            'rate_limited' => 'Zu viele Sendungen in kurzer Zeit. Bitte warten Sie einen Moment und versuchen Sie es erneut.',
        ],
        'validation' => [
            'required' => 'Das Feld :attribute ist erforderlich.',
            'email' => 'Bitte geben Sie eine gültige E-Mail-Adresse ein.',
            'max' => 'Das Feld :attribute darf höchstens :max Zeichen lang sein.',
            'min' => 'Das Feld :attribute muss mindestens :min Zeichen lang sein.',
            'accepted' => 'Bitte stimmen Sie zu, um fortzufahren.',
            'phone' => 'Bitte geben Sie eine gültige Telefonnummer mit Ländervorwahl ein (z. B. +49 …).',
        ],
    ],
];
