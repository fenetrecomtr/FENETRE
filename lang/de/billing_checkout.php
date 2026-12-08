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

    'mail' => [
        'profile_changed_subject' => 'Ihre Rechnungsdaten wurden geändert',
        'profile_changed_title' => 'Rechnungsdaten geändert',
        'profile_changed_intro' => 'Die Rechnungs-E-Mail oder die Steuernummer Ihres :brand-Rechnungskontos wurde soeben geändert.',
        'profile_changed_notice' => 'Wenn Sie die Änderung vorgenommen haben, können Sie diese E-Mail ignorieren. Andernfalls kontaktieren Sie uns bitte umgehend, damit wir Ihr Konto sichern können.',
    ],

    'portal' => [
        'cancel' => 'Abonnement Kündigen',
        'cancel_note' => 'Grund für die Kündigung (optional)',
        'print' => 'Drucken / Als PDF Speichern',
        'flash' => [
            'cancelled' => 'Ihr Abonnement wird zum Ende des laufenden Zeitraums gekündigt.',
            'resumed' => 'Die Kündigung wurde zurückgenommen; Ihr Abonnement verlängert sich weiter.',
            'plan_scheduled' => 'Der Tarifwechsel wird zum Ende des laufenden Zeitraums wirksam.',
            'method_submitted' => 'Ihre Zahlungsmethode wurde übermittelt. Sie erscheint in der Liste, sobald der Anbieter sie bestätigt hat.',
            'profile_saved' => 'Ihre Rechnungsdaten wurden aktualisiert.',
        ],
        'errors' => [
            'cannot_resume' => 'Die Kündigung kann für dieses Abonnement nicht zurückgenommen werden.',
            'plan_unavailable' => 'Ein Wechsel auf den gewählten Tarif ist nicht möglich.',
        ],
    ],

];
