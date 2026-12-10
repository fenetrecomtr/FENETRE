<?php

/*
| Checkout-Seiten und Kundenportal für die Abrechnung (öffentliche Oberfläche ohne Anmeldung).
| Überschriften, Schaltflächen und Tabellenköpfe in Titelschreibweise; Sätze in normaler Schreibweise.
*/

return [
    'fields' => [
        'plan' => 'Tarif',
        'period' => 'Abrechnungszeitraum',
        'currency' => 'Währung',
        'coupon' => 'Gutscheincode',
        'country' => 'Land',
        'name' => 'Name oder Firma',
        'email' => 'E-Mail',
        'tax_id' => 'Steuernummer',
        'tax_office' => 'Finanzamt',
        'city' => 'Ort',
        'postal_code' => 'Postleitzahl',
        'address' => 'Anschrift',
        'accept_terms' => 'Bedingungen',
    ],

    'errors' => [
        'rate_limited' => 'Zu viele Versuche in kurzer Zeit. Bitte warten Sie einen Moment und versuchen Sie es erneut.',
        'too_many_failures' => 'Es gab mehrere fehlgeschlagene Zahlungsversuche in Folge. Aus Sicherheitsgründen versuchen Sie es bitte später erneut.',
        'currency_unavailable' => 'In der gewählten Währung sind derzeit keine Zahlungen möglich.',
        'gateway_unavailable' => 'Der Zahlungsdienstleister ist derzeit nicht erreichbar. Ihre Bestellung bleibt erhalten; bitte versuchen Sie es in einigen Minuten erneut.',
        'already_paid' => 'Diese Bestellung wurde bereits bezahlt.',
        'order_not_payable' => 'Diese Bestellung kann nicht bezahlt werden.',
        'order_expired' => 'Diese Bestellung ist abgelaufen. Bitte geben Sie eine neue Bestellung auf.',
        'busy' => 'Ihre Bestellung wird verarbeitet. Bitte warten Sie einige Sekunden, ohne die Seite zu schließen.',
        'price_unavailable' => 'Der gewählte Tarif wird in dieser Währung und diesem Abrechnungszeitraum nicht angeboten.',
        'price_changed' => 'Der Preis wurde aktualisiert. Bitte prüfen Sie die neue Übersicht und bestätigen Sie Ihre Bestellung erneut.',
        'tax_id_invalid' => 'Die eingegebene Steuernummer ist ungültig.',
        'verification_failed' => 'Die Sicherheitsprüfung konnte nicht abgeschlossen werden. Bitte senden Sie das Formular erneut ab.',
        'plan_unavailable' => 'Der gewählte Tarif kann nicht gekauft werden.',
    ],

    'access' => [
        'conflict' => 'Diese E-Mail-Adresse ist bereits registriert. Gehört sie Ihnen, legen Sie über den gesendeten Link Ihr Passwort fest und melden Sie sich an.',
    ],

];
