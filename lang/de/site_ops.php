<?php

/*
| Genel site işletimi: zamanlanmış yayın, form bildirimi (e-posta + panel) ve bakım komutları.
*/

return [
    'commands' => [
        'published' => 'Veröffentlicht: :published; fehlgeschlagen: :failed.',
        'pruned' => 'Gelöscht. Formulareinträge: :forms; 404-Zählerzeilen: :hits.',
        'pruned_cache' => 'Gelöscht. Seiten-Cache-Dateien: :files; abgelaufene Cache-Zeilen: :rows.',
    ],
    'scheduled_failed' => [
        'title' => 'Geplante Veröffentlichung fehlgeschlagen',
        'body' => '„:title“ konnte nicht rechtzeitig veröffentlicht werden: :reason',
    ],
    'mail' => [
        'subject' => '[:brand] Neuer Eintrag: :form',
        'title' => 'Neuer Eintrag: :form',
        'field' => 'Feld',
        'value' => 'Wert',
        'reference' => 'Referenz: :reference',
        'intro' => 'Über Ihre Website ist ein neuer Eintrag eingegangen: :form.',
        'fields' => [
            'name' => 'Name',
            'email' => 'E-Mail',
            'phone' => 'Telefon',
            'company' => 'Unternehmen',
            'subject' => 'Betreff',
            'received' => 'Eingegangen am',
            'language' => 'Sprache',
            'source' => 'Quellseite',
        ],
        'sections' => [
            'details' => 'Angaben zum Eintrag',
            'message' => 'Nachricht',
        ],
        'open' => 'Im Panel anzeigen',
        'reply_hint' => 'Wenn Sie auf diese E-Mail antworten, geht Ihre Antwort direkt an den Absender.',
        'notice' => 'Diese Nachricht wurde gemäß den Benachrichtigungseinstellungen für Formulare Ihrer Website gesendet.',
    ],
    'panel' => [
        'title' => 'Neuer Eintrag: :form',
        'body' => 'Referenz: :reference',
    ],
    'audit_links' => [
        'clean' => 'Keine defekten internen Links.',
        'found' => ':count defekter interner Link gefunden.|:count defekte interne Links gefunden.',
        'content' => 'Inhalt',
        'locale' => 'Sprache',
        'link' => 'Link',
        'notification_title' => 'Defekte interne Links gefunden',
        'notification_body' => 'Die wöchentliche Prüfung hat defekte interne Links gefunden (:count); Details liefert der Befehl `site:audit-links`.',
    ],
];
