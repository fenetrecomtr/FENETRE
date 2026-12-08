<?php

/*
| İletişim ve API güvenlik metinleri: ayar doğrulamaları, tercih sayfası, test gönderimi, özetler ve sürücü uyarıları.
*/

return [

    'destination_denied' => 'Für Änderungen an Server, Port, Benutzername oder Verschlüsselung ist die Berechtigung zur Verwaltung von Geheimnissen erforderlich; diese Felder wurden nicht gespeichert.',
    'private_host' => 'Der Servername darf nicht auf ein internes Netzwerk (lokaler Name oder privater IP-Bereich) verweisen.',
    'preferences' => [
        'title' => 'E-Mail-Einstellungen',
        'intro' => 'Hier verwalten Sie die optionalen Nachrichten, die :brand Ihnen sendet.',
        'saved' => 'Ihre Einstellungen wurden gespeichert.',
        'save' => 'Speichern',
        'mandatory' => 'Sicherheits-, Konto- und Rechnungsnachrichten sind für den Betrieb des Dienstes erforderlich und können nicht deaktiviert werden.',
        'descriptions' => [
            'product' => 'Neue Versionen und Produktankündigungen.',
            'marketing' => 'Werbe- und Marketingnachrichten (nur mit Ihrer Einwilligung).',
        ],
    ],
    'test_sms' => [
        'not_allowed' => 'Test-SMS können nur an die in der Konfiguration erlaubten Testnummern gesendet werden (COMMS_SMS_TEST_NUMBERS).',
    ],

];
