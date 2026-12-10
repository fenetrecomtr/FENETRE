<?php

/*
| Dış kanal altyapısı metinleri: e-posta DNS sağlık denetimi ve kanal komutlarının çıktıları.
*/

return [
    'dns' => [
        'no_domain' => 'Die Absenderdomain konnte nicht ermittelt werden. Legen Sie die Absender-E-Mail-Adresse oder die DNS-Domain in den Einstellungen fest.',
        'spf_missing' => 'Es wurde kein SPF-Eintrag gefunden. Fügen Sie einen TXT-Eintrag „v=spf1“ hinzu, der Ihre Versandserver autorisiert.',
        'spf_multiple' => 'Es existiert mehr als ein SPF-Eintrag. Empfänger werten das als Fehler; fassen Sie die Einträge zu einem zusammen.',
        'spf_permissive' => 'Der SPF-Eintrag erlaubt jeden Absender. Beenden Sie den Eintrag mit „~all“ oder „-all“.',
        'spf_ok' => 'Der SPF-Eintrag ist gültig.',
        'dkim_no_selector' => 'Es ist kein DKIM-Selektor konfiguriert. Tragen Sie den zu prüfenden Selektor in den Einstellungen ein.',
        'dkim_missing' => 'Für den Selektor „:selector“ wurde kein gültiger öffentlicher DKIM-Schlüssel gefunden.',
        'dkim_ok' => 'Der öffentliche DKIM-Schlüssel für den Selektor „:selector“ ist gültig.',
        'dmarc_missing' => 'Es wurde kein DMARC-Eintrag gefunden. Fügen Sie unter dem Namen „_dmarc“ einen TXT-Eintrag „v=DMARC1“ hinzu.',
        'dmarc_monitoring_only' => 'Die DMARC-Richtlinie dient nur der Überwachung („p=none“). Wechseln Sie bei Bereitschaft zu „quarantine“ oder „reject“.',
        'dmarc_ok' => 'Der DMARC-Eintrag ist gültig und eine durchsetzende Richtlinie ist aktiv.',
    ],
    'commands' => [
        'inbound_not_configured' => 'Das Bounce-Postfach ist nicht konfiguriert; der Abruf wurde übersprungen.',
        'inbound_done' => ':read Nachrichten gelesen: :processed verarbeitet, :ignored ignoriert, :duplicate Duplikate.',
        'prune_done' => 'Versandprotokoll bereinigt: :bodies_purged Inhalte geleert, :messages_deleted Einträge gelöscht, :inbound_deleted eingehende Ereignisse gelöscht.',
        'digest_more' => '... und :count weitere Benachrichtigung|... und :count weitere Benachrichtigungen',
        'digests_done' => 'Tägliche Zusammenfassung abgeschlossen: :count Zusammenfassung gesendet.|Tägliche Zusammenfassung abgeschlossen: :count Zusammenfassungen gesendet.',
        'sms_reports_done' => 'SMS-Berichte verarbeitet: :processed aktualisiert, :ignored ignoriert, :duplicate Duplikate.',
        'dns_check' => 'Prüfung',
        'dns_status' => 'Status',
        'dns_host' => 'DNS-Name',
        'dns_message' => 'Details',
    ],
];
