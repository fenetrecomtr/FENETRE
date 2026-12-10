<?php

/*
| Oberflächentexte des öffentlichen Support-Portals (/support) und der öffentlichen Statusseite (/status).
| Feldnamen und Validierungsattribute stehen in `support_portal`, das Status-, Vorfall- und E-Mail-Vokabular in `monitoring_status`.
*/

return [
    'support' => [
        'script_wait' => 'Das Formular wird vorbereitet. Bleibt die Schaltfläche gesperrt, prüfen Sie Ihre Verbindung und laden Sie die Seite neu; Ihre Eingaben bleiben auf dieser Seite erhalten.',
        'request_error' => [
            'network' => 'Die Anfrage konnte nicht gesendet werden. Prüfen Sie Ihre Verbindung und versuchen Sie es erneut; Ihre Eingaben bleiben erhalten.',
            'offline' => 'Sie sind offline. Versuchen Sie es erneut, sobald die Verbindung wieder besteht; Ihre Eingaben bleiben erhalten.',
            'expired' => 'Die Seite ist abgelaufen. Laden Sie sie neu, um fortzufahren.',
            'throttled' => 'Zu viele Versuche in kurzer Zeit. Warten Sie einen Moment und versuchen Sie es erneut.',
            'server' => 'Der Vorgang konnte nicht abgeschlossen werden. Versuchen Sie es in Kürze erneut; Ihre Eingaben bleiben erhalten.',
            'retry' => 'Erneut versuchen',
            'reload' => 'Seite neu laden',
        ],
        'home' => [
            'title' => 'Support-Center',
            'description' => 'Senden Sie uns hier Ihre Frage oder Anfrage. Während Sie den Betreff eingeben, liefern vorgeschlagene Hilfeartikel oft sofort eine Lösung.',
            'form' => [
                'title' => 'Support-Anfrage erstellen',
                'description' => 'Je genauer Ihre Beschreibung ist, desto schneller können wir antworten.',
                'optional' => 'Optionale Angaben',
                'help' => [
                    'subject' => 'Fassen Sie Ihr Anliegen kurz zusammen.',
                    'body' => 'Beschreiben Sie, was Sie versucht haben, was passiert ist und welche Fehlermeldung erschienen ist.',
                    'domain' => 'Die Domain, auf der das Problem auftritt, zum Beispiel example.com.',
                    'license_key' => 'Wird er bestätigt, verknüpfen wir Ihre Anfrage mit Ihrer Lizenz; andernfalls wird er ignoriert.',
                    'attachments' => 'Bis zu :count Dateien. Dateien, die die Sicherheitsprüfung nicht bestehen, werden nicht angenommen.',
                ],
                'consent' => 'Ich bin damit einverstanden, dass meine personenbezogenen Daten zur Bearbeitung meiner Anfrage verarbeitet werden.',
                'submit' => 'Anfrage senden',
                'noscript' => 'Die Bot-Prüfung erfordert JavaScript. Aktivieren Sie JavaScript, um das Formular zu senden, oder schicken Sie Ihre Anfrage per E-Mail.',
            ],
            'suggestions' => [
                'title' => 'Bitte zuerst ansehen',
                'description' => 'Diese Artikel zu Ihrem Thema lösen das Problem möglicherweise.',
                'dismiss' => 'Nicht hilfreich',
            ],
            'aside_label' => 'Hilfe und Kontakt',
            'lookup' => [
                'title' => 'Meine Anfragen finden',
                'description' => 'Geben Sie Ihre E-Mail-Adresse ein; wir senden Ihnen einen Link zu Ihren letzten Anfragen.',
                'submit' => 'Link senden',
                'sent' => 'Falls zu dieser Adresse eine Anfrage vorliegt, haben wir einen Link gesendet, der :hours Stunden gültig ist. Prüfen Sie Ihren Posteingang und Spam-Ordner.',
                'noscript' => 'Die Bot-Prüfung erfordert JavaScript. Aktivieren Sie JavaScript, um einen Link anzufordern.',
            ],
            'status' => [
                'title' => 'Systemstatus',
                'description' => 'Sehen Sie den aktuellen Zustand unserer Dienste und Wartungsankündigungen ein.',
                'open' => 'Statusseite öffnen',
            ],
            'contact' => [
                'title' => 'Weitere Wege',
                'description' => 'Sie erreichen uns auch direkt.',
            ],
        ],
        'received' => [
            'title' => 'Anfrage eingegangen',
            'description' => 'Ihre Anfrage ist beim Support-Team eingegangen. Eine E-Mail mit Ihrer Anfragenummer und dem Verfolgungslink folgt in Kürze.',
            'reference' => 'Ihre Anfragenummer',
            'next' => [
                'title' => 'Wie es weitergeht',
                'steps' => [
                    'confirm' => [
                        'title' => 'Bestätigungs-E-Mail',
                        'description' => 'Sie erhalten eine E-Mail mit Ihrer Anfragenummer und dem Verfolgungslink.',
                    ],
                    'review' => [
                        'title' => 'Prüfung durch das Team',
                        'description' => 'Unser Support-Team prüft Ihre Anfrage und fragt bei Bedarf nach weiteren Angaben.',
                    ],
                    'reply' => [
                        'title' => 'Antwort',
                        'description' => 'Antworten kommen per E-Mail; über denselben Link können Sie den Austausch fortsetzen.',
                    ],
                ],
            ],
            'rejected' => [
                'title' => 'Einige Anhänge wurden nicht hinzugefügt',
                'description' => 'Diese Dateien wurden nicht angehängt, weil sie die Sicherheitsprüfung nicht bestanden haben.',
            ],
            'back' => 'Zurück zum Support-Center',
        ],
        'tickets' => [
            'title' => 'Meine Anfragen',
            'description' => 'Anfragen der letzten :days Tage. Wählen Sie eine Anfrage, um Details und den Verlauf zu sehen.',
            'columns' => [
                'number' => 'Nr.',
                'subject' => 'Betreff',
                'status' => 'Bearbeitungsstand',
                'updated' => 'Letzte Änderung',
            ],
            'new' => 'Neue Anfrage erstellen',
            'empty' => [
                'title' => 'Keine Anfragen gefunden',
                'description' => 'Zu dieser Adresse liegen keine aktuellen Anfragen vor.',
            ],
        ],
        'ticket' => [
            'page_title' => 'Anfrage :number',
            'details' => 'Angaben zur Anfrage',
            'fields' => [
                'number' => 'Anfragenummer',
                'status' => 'Bearbeitungsstand',
                'type' => 'Art',
                'opened' => 'Erstellt',
                'updated' => 'Letzte Aktivität',
            ],
            'conversation' => [
                'title' => 'Verlauf',
                'you' => 'Sie',
                'redacted' => 'Diese Nachricht wurde aus Datenschutzgründen entfernt.',
                'empty' => 'In dieser Anfrage gibt es noch keine anzeigbaren Nachrichten.',
            ],
            'reply' => [
                'title' => 'Antwort schreiben',
                'help' => 'Ihre Antwort wird per E-Mail an das Support-Team übermittelt.',
                'submit' => 'Antwort senden',
                'sent' => 'Ihre Antwort wurde gesendet. Wir melden uns so bald wie möglich.',
                'resolve' => 'Mein Problem ist gelöst',
                'resolve_help' => 'Ist Ihr Problem behoben, können Sie die Anfrage als gelöst markieren.',
            ],
            'status' => [
                'new' => 'Eingegangen',
                'open' => 'In Bearbeitung',
                'pending' => 'Wartet auf Ihre Antwort',
                'on_hold' => 'Zurückgestellt',
                'resolved' => 'Gelöst',
                'closed' => 'Geschlossen',
                'merged' => 'Geschlossen',
            ],
        ],
        'csat' => [
            'title' => 'Zufriedenheitsumfrage',
            'description' => 'Ihre Rückmeldung hilft uns, unseren Service zu verbessern.',
            'ticket' => 'Anfrage :number',
            'question' => 'Wie zufrieden sind Sie mit der Lösung Ihrer Anfrage?',
            'scale' => [
                'low' => 'Überhaupt nicht zufrieden',
                'high' => 'Sehr zufrieden',
            ],
            'comment' => 'Ihr Kommentar',
            'comment_help' => 'Höchstens :max Zeichen.',
            'choose_rating' => 'Bitte wählen Sie eine Bewertung.',
            'submit' => 'Bewertung senden',
            'thanks' => [
                'title' => 'Vielen Dank',
                'description' => 'Ihre Rückmeldung wurde gespeichert.',
                'badge' => 'Vielen Dank',
            ],
            'invalid' => [
                'title' => 'Link ungültig',
                'description' => 'Dieser Umfragelink ist ungültig oder abgelaufen.',
                'badge' => 'Ungültiger Link',
            ],
        ],
        'denied' => [
            'title' => 'Dieser Link kann nicht geöffnet werden',
            'description' => 'Der Link ist möglicherweise ungültig, abgelaufen oder widerrufen. Unten können Sie mit Ihrer E-Mail-Adresse einen neuen Link anfordern.',
        ],
    ],

    'status' => [
        'overall' => [
            'operational' => 'Alle Systeme laufen einwandfrei.',
            'degraded' => 'Bei einigen Diensten ist die Leistung eingeschränkt.',
            'partial_outage' => 'Bei einigen Diensten liegt eine Störung vor.',
            'major_outage' => 'Bei den Diensten liegt eine schwere Störung vor.',
            'maintenance' => 'Geplante Wartungsarbeiten laufen.',
        ],
        'updated' => 'Zuletzt aktualisiert: :time',
        'strip' => [
            'label' => 'Zusammenfassung der Komponentenzustände',
        ],
        'components' => [
            'title' => 'Dienste',
            'uptime' => ':percent Verfügbarkeit',
            'no_data' => 'Noch keine Messwerte',
        ],
        'bars' => [
            'summary' => 'Täglicher Zustand der letzten :days Tage',
            'older' => 'vor :days Tagen',
            'today' => 'Heute',
            'no_data' => 'Keine Daten',
            'details' => 'Tagesdetails',
            'columns' => [
                'day' => 'Tag',
                'status' => 'Zustand',
                'downtime' => 'Ausfallzeit',
            ],
            'minutes' => ':count Min.',
            'clear' => 'In den letzten :days Tagen wurde keine Ausfallzeit erfasst.',
        ],
        'incidents' => [
            'active' => [
                'title' => 'Laufende Vorfälle',
                'none' => 'Derzeit liegen keine laufenden Vorfälle vor.',
            ],
            'recent' => [
                'title' => 'Frühere Vorfälle',
                'none' => 'In den letzten :days Tagen wurde kein Vorfall behoben.',
            ],
            'started' => 'Beginn',
            'resolved' => 'Behoben',
            'impact' => 'Auswirkung',
            'updates' => 'Aktualisierungen',
            'no_updates' => 'Zu diesem Vorfall wurde noch keine Aktualisierung veröffentlicht.',
            'back' => 'Zurück zur Statusseite',
        ],
        'maintenance' => [
            'title' => 'Wartungsankündigungen',
            'active' => 'Laufende Wartung',
            'upcoming' => 'Anstehende Wartung',
        ],
        'subscribe' => [
            'title' => 'Aktualisierungen abonnieren',
            'description' => 'Erhalten Sie Ankündigungen zu Vorfällen und Wartungen per E-Mail. Das Abonnement beginnt mit dem Bestätigungslink in der E-Mail.',
            'email' => 'E-Mail-Adresse',
            'submit' => 'Abonnieren',
            'trap' => 'Dieses Feld bitte leer lassen',
            'feeds' => 'Feeds',
        ],
        'subscription' => [
            'received' => [
                'title' => 'Prüfen Sie Ihr Postfach',
                'description' => 'Ist die Adresse gültig, haben wir einen Bestätigungslink gesendet. Das Abonnement beginnt, sobald Sie den Link öffnen.',
            ],
            'confirm' => [
                'title' => 'Abonnement bestätigen',
                'description' => 'Verwenden Sie die Schaltfläche unten, um Statusbenachrichtigungen zu erhalten.',
            ],
            'confirmed' => [
                'title' => 'Abonnement bestätigt',
                'description' => 'Wir senden Ankündigungen zu Vorfällen und Wartungen an diese Adresse.',
            ],
            'unavailable' => [
                'title' => 'Bestätigung nicht abgeschlossen',
                'description' => 'Dieses Abonnement lässt sich nicht bestätigen; möglicherweise wurde es bereits beendet. Auf der Statusseite können Sie es erneut abschließen.',
            ],
            'unsubscribe' => [
                'title' => 'Abonnement beenden',
                'description' => 'Verwenden Sie die Schaltfläche unten, um keine Statusbenachrichtigungen mehr an diese Adresse zu erhalten.',
            ],
            'unsubscribed' => [
                'title' => 'Abonnement beendet',
                'description' => 'Wir senden an diese Adresse keine Statusbenachrichtigungen mehr. Falls Sie es sich anders überlegen, können Sie auf der Statusseite erneut abonnieren.',
            ],
            'error' => [
                'title' => 'Abonnement nicht gespeichert',
                'description' => 'Geben Sie eine gültige E-Mail-Adresse ein und versuchen Sie es erneut.',
            ],
            'back' => 'Zurück zur Statusseite',
        ],
    ],
];
