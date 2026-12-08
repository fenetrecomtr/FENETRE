<?php

/*
| Genel site işletimi: zamanlanmış yayın, form bildirimi (e-posta + panel) ve bakım komutları.
*/

return [
    'commands' => [
        'published' => ':published Inhalt(e) veröffentlicht, :failed fehlgeschlagen.',
        'pruned' => ':forms Formulareinträge und :hits 404-Zählerzeilen gelöscht.',
        'hits_flushed' => 'Trefferzähler für :count Weiterleitung(en) geschrieben.',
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
        'found' => ':count defekte(r) interne(r) Link(s) gefunden.',
        'content' => 'Inhalt',
        'locale' => 'Sprache',
        'link' => 'Link',
    ],
];
