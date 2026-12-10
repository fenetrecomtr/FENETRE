<?php

/*
| Seiten des Bestellablaufs: Bestellformular, Zahlungslink und Ergebnisseiten (öffentliche Oberfläche ohne Anmeldung).
| Feldbezeichnungen, Validierungsnamen und Fehlermeldungen stehen in `billing_checkout.php`.
| Es gilt die Schreibweise des Deutschen: Überschriften und Schaltflächen als Satz, Nomen groß.
*/

return [
    'page' => [
        'checkout' => [
            'title' => 'Kasse',
            'description' => 'Wählen Sie Ihren Tarif, geben Sie Ihre Rechnungsdaten ein und schließen Sie die Bestellung auf der sicheren Zahlungsseite ab.',
        ],
        'pay' => [
            'title' => 'Bestellung bezahlen',
            'description' => 'Prüfen Sie Ihre Bestellübersicht und wechseln Sie zur sicheren Zahlungsseite.',
        ],
    ],

    'sections' => [
        'plan' => 'Tarif und Abrechnungszeitraum',
        'plan_description' => 'Wählen Sie den Tarif, den Abrechnungszeitraum und die Währung.',
        'invoice' => 'Rechnungsdaten',
        'invoice_description' => 'Ihre Rechnung wird mit diesen Angaben ausgestellt; Zahlungslink und Lizenzdaten gehen an Ihre E-Mail-Adresse.',
        'coupon' => 'Gutschein',
        'summary' => 'Bestellübersicht',
        'order' => 'Bestelldetails',
    ],

    'fields' => [
        'modules' => 'Zusatzmodule',
        'invoice_type' => 'Rechnungsart',
    ],

    'kinds' => [
        'individual' => 'Privatperson',
        'corporate' => 'Unternehmen',
    ],

    'help' => [
        'text' => 'Brauchen Sie Hilfe? Schreiben Sie uns:',
        'email' => 'Rechnung und Zahlungslink werden an diese Adresse gesendet.',
        'tax_id' => 'Die Steuernummer wird auf der Rechnung ausgewiesen. Bei Unternehmen in der EU wird die USt-IdNr. geprüft.',
    ],

    'actions' => [
        'new_order' => 'Neue Bestellung aufgeben',
        'update_summary' => 'Übersicht aktualisieren',
        'apply_coupon' => 'Gutschein einlösen',
        'continue_payment' => 'Weiter zur Zahlung',
        'pay' => 'Jetzt bezahlen',
        'retry' => 'Zahlung erneut versuchen',
        'open_portal' => 'Zum Kundenbereich',
        'download_invoice' => 'Rechnung herunterladen',
    ],

    'consent' => [
        'label' => 'Ich habe die :terms und die :privacy gelesen und akzeptiere sie.',
        'terms' => 'Verkaufsbedingungen',
        'privacy' => 'Datenschutzerklärung',
        'plain' => 'Ich habe die Verkaufsbedingungen und die Datenschutzerklärung gelesen und akzeptiere sie.',
    ],

    'security' => [
        'closed' => 'Das Bestellformular ist geschlossen, da die Sicherheitsprüfung derzeit nicht durchgeführt werden kann. Bitte versuchen Sie es später erneut.',
        'captcha_noscript' => 'Für die Sicherheitsprüfung ist JavaScript erforderlich.',
        'trap' => 'Dieses Feld bitte leer lassen',
    ],

    'errors' => [
        'summary_title' => 'Bitte korrigieren Sie die folgenden Angaben.',
    ],

    'empty' => [
        'title' => 'Keine Tarife verfügbar',
        'description' => 'Bitte versuchen Sie es später erneut oder kontaktieren Sie uns.',
        'pricing' => 'Preise ansehen',
        'contact' => 'Kontakt aufnehmen',
    ],

    'summary' => [
        'subtotal' => 'Zwischensumme',
        'discount' => 'Rabatt',
        'discount_coupon' => 'Rabatt (:code)',
        'tax' => "MwSt. (:rate\u{00A0}%)",
        'total' => 'Gesamtsumme',
        'coupon_applied' => 'Gutschein angewendet: :code',
        'empty' => 'Wählen Sie Tarif, Abrechnungszeitraum und Währung, um die Übersicht zu sehen.',
        'secure_note' => 'Die Zahlung erfolgt auf der sicheren Seite des Zahlungsanbieters; Ihre Kartendaten speichern wir nicht.',
        'stale' => 'Die Übersicht konnte nicht aktualisiert werden. Die folgenden Beträge sind möglicherweise veraltet; aktualisieren Sie die Übersicht erneut, bevor Sie zur Zahlung gehen.',
        'not_current' => 'Nicht aktuell',
    ],

    'order' => [
        'number' => 'Bestellnummer',
        'date' => 'Bestelldatum',
        'buyer' => 'Käufer',
        'email' => 'E-Mail',
    ],

    'pay' => [
        'valid_until' => 'Dieser Link ist bis :date gültig.',
        'reasons' => [
            'paid' => 'Diese Bestellung wurde bereits bezahlt.',
            'cancelled' => 'Diese Bestellung wurde storniert und kann nicht bezahlt werden.',
            'expired' => 'Diese Bestellung ist abgelaufen. Sie können eine neue Bestellung aufgeben.',
        ],
    ],

    'result' => [
        'refreshing' => 'Das Ergebnis wird erwartet. Diese Seite aktualisiert sich alle paar Sekunden von selbst.',
        'delayed' => 'Das Ergebnis dauert länger als erwartet. Wir informieren Sie per E-Mail; Sie können diese Seite schließen.',
        'success' => [
            'title' => 'Zahlung eingegangen',
            'badge' => 'Erfolgreich',
            'description' => 'Ihre Bestellung ist abgeschlossen. Rechnung und Lizenzdaten finden Sie unten und in Ihrer E-Mail.',
        ],
        'activating' => [
            'title' => 'Ihr Konto wird eingerichtet',
            'badge' => 'In Bearbeitung',
            'description' => 'Ihre Zahlung ist eingegangen. Lizenz und Rechnung stehen in wenigen Sekunden bereit.',
        ],
        'processing' => [
            'title' => 'Zahlung wird bestätigt',
            'badge' => 'Ausstehend',
            'description' => 'Ihr Zahlungsdienstleister bestätigt die Transaktion. Bitte lassen Sie diese Seite geöffnet.',
        ],
        'failed' => [
            'title' => 'Zahlung nicht abgeschlossen',
            'badge' => 'Fehlgeschlagen',
            'description' => 'Die Zahlung konnte nicht durchgeführt werden. Sie können es mit derselben Bestellung erneut versuchen oder eine andere Zahlungsart wählen.',
        ],
        'incomplete' => [
            'title' => 'Zahlung unvollständig',
            'badge' => 'Unvollständig',
            'description' => 'Sie haben die Zahlungsseite verlassen, bevor die Zahlung abgeschlossen war. Ihre Bestellung bleibt erhalten; Sie können die Zahlung mit derselben Bestellung erneut versuchen.',
        ],
        'abandoned' => [
            'title' => 'Zahlung abgebrochen',
            'badge' => 'Abgebrochen',
            'description' => 'Es wurde keine Zahlung vorgenommen. Ihre Bestellung bleibt erhalten; Sie können die Zahlung jederzeit fortsetzen.',
        ],
        'expired' => [
            'title' => 'Bestellung abgelaufen',
            'badge' => 'Abgelaufen',
            'description' => 'Die Zahlungsfrist für diese Bestellung ist verstrichen. Sie können eine neue Bestellung aufgeben.',
        ],
        'cancelled' => [
            'title' => 'Bestellung storniert',
            'badge' => 'Storniert',
            'description' => 'Diese Bestellung wurde storniert. Bei Bedarf können Sie eine neue Bestellung aufgeben.',
        ],
        'review' => [
            'title' => 'Zahlung wird geprüft',
            'badge' => 'In Prüfung',
            'description' => 'Unser Team prüft die Zahlung zur Verifizierung. Das Ergebnis teilen wir Ihnen per E-Mail mit.',
        ],
    ],

    'next' => [
        'title' => 'Nächste Schritte',
        'license_key' => 'Lizenzschlüssel',
        'license_key_note' => 'Dieser Schlüssel wird nur einmal angezeigt. Bitte speichern Sie ihn jetzt an einem sicheren Ort.',
        'license_emailed' => 'Ihr Lizenzschlüssel wurde an :email gesendet.',
        'invoice' => 'Ihre Rechnung wurde unter der Nummer :number ausgestellt.',
        'invoice_pending' => 'Ihre Rechnung wird erstellt und an :email gesendet.',
        'portal' => 'Rechnungen, Abonnement und Lizenzen verwalten Sie im Kundenbereich.',
    ],

    'link_invalid' => [
        'title' => 'Link ungültig',
        'description' => 'Dieser Zahlungslink ist ungültig oder abgelaufen.',
        'empty_title' => 'Link kann nicht geöffnet werden',
        'empty_description' => 'Zur Sicherheit sind Zahlungslinks nur begrenzt gültig. Sie können eine neue Bestellung aufgeben oder uns kontaktieren.',
    ],
];
