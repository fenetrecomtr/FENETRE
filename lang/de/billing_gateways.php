<?php

return [

    'commands' => [
        'renewed' => 'Verlängerungslauf abgeschlossen: :invoiced Rechnungen erstellt, :charged Abbuchungen gestartet, :past_due Abonnements überfällig, :ended Abonnements beendet, :trials Testphasen abgelaufen.',
        'dunning' => 'Mahnlauf abgeschlossen: :retried erneute Versuche, :notices letzte Mahnungen, :suspended Sperrungen, :cancelled Kündigungen.',
        'reminders' => ':count Erinnerung versendet.|:count Erinnerungen versendet.',
        'reconciled' => 'Abgleich abgeschlossen: :synced Zahlungen beim Anbieter abgefragt, :fulfilled Bestellungen erneut zur Erfüllung eingeplant, :refunds ausstehende Erstattungen erneut übermittelt.',
        'ledger_reconciled' => 'Kontenabstimmung abgeschlossen: :checked Kunden-/Währungspaare geprüft, :drifted mit Abweichung.',
        'pruned' => 'Die Nutzdaten von :count Zahlungsereignis wurden gelöscht.|Die Nutzdaten von :count Zahlungsereignissen wurden gelöscht.',
        'invoice_pdfs' => 'Rechnungs-PDFs erzeugt: :generated; fehlgeschlagen: :failed.',
    ],

    'checkout' => [
        /* Ödeme sayfasında kalem adı bulunamadığında gösterilen satır adı. */
        'fallback_item' => 'Bestellung',
    ],

    'config' => [
        'ok' => 'Die Zahlungskonfiguration ist gültig.',
        'unavailable' => 'Der Zahlungstreiber „:gateway“ ist in dieser Umgebung nicht verfügbar.',
        'missing' => 'Für „:gateway“ fehlt eine erforderliche Einstellung: :key',
        'turnstile_missing' => 'Der Bot-Schutz (Turnstile) ist erforderlich, aber Website- oder geheimer Schlüssel sind nicht konfiguriert; das Bestellformular bleibt geschlossen.',
        'legal_missing' => 'Kein Link „:document“ für die Sprache :locale: Veröffentlichen Sie die Seite im Panel oder setzen Sie die Adresse in der Umgebung.',
        'documents' => [
            'terms' => 'Nutzungsbedingungen',
            'privacy' => 'Datenschutz',
        ],
        'redirect_origin_missing' => 'Der Weiterleitungsursprung der Zahlungsseite von „:gateway“ lässt sich nicht ableiten; die Sicherheitsrichtlinie würde die Zahlung blockieren. Legen Sie den Weiterleitungsursprung fest.',
    ],

];
