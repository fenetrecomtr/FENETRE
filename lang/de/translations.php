<?php

return [
    'title' => 'Übersetzungsverwaltung',
    'heading' => 'Übersetzungsverwaltung',
    'columns' => [
        'group' => 'Datei',
        'key' => 'Schlüssel',
    ],
    'status' => [
        'missing' => 'Fehlt',
        'overridden' => 'Bearbeitet',
    ],
    'stats' => [
        'missing' => ':locale: :count fehlen',
        'complete' => ':locale: vollständig',
    ],
    'filters' => [
        'group' => 'Datei',
        'missing_locale' => 'Sprache mit fehlender Übersetzung',
        'any_missing' => 'In irgendeiner Sprache fehlend',
        'overridden' => 'Nur Bearbeitete',
    ],
    'actions' => [
        'edit' => 'Bearbeiten',
        'edit_heading' => 'Übersetzung bearbeiten',
        'revert' => 'Auf Dateiwert zurücksetzen',
        'revert_heading' => 'Auf den Dateiwert zurücksetzen?',
        'revert_description' => 'Alle im Panel eingegebenen Werte für diesen Schlüssel werden gelöscht; es gelten wieder die Werte aus den Sprachdateien.',
        'export' => 'Exportieren',
        'export_scope' => 'Umfang',
        'export_overrides' => 'Nur im Panel bearbeitete',
        'export_all' => 'Alle Übersetzungen',
    ],
    'form' => [
        'key' => 'Schlüssel',
        'file_value' => 'Dateiwert: :value',
        'hint' => 'Ein leeres Feld oder die Eingabe des Dateiwerts setzt auf den Dateiwert zurück. Platzhalter (z. B. :name) müssen unverändert bleiben.',
    ],
    'notifications' => [
        'saved' => 'Übersetzung gespeichert.',
        'reverted' => 'Auf den Dateiwert zurückgesetzt.',
    ],
    'validation' => [
        'placeholders' => 'Die Platzhalter müssen mit dem Quelltext übereinstimmen. Erwartet: :expected',
        'too_long' => 'Eine Übersetzung darf höchstens :max Zeichen lang sein.',
        'readonly_group' => 'Diese Übersetzungsgruppe (:group) enthält Sicherheitsmeldungen und kann nicht über das Panel geändert werden.',
        'no_html' => 'Eine Übersetzung muss reiner Text sein; die Zeichen "<" und ">" sind nicht erlaubt.',
        'critical_group' => 'Diese Übersetzungsgruppe (:group) enthält kritische Inhalte wie E-Mails, Bestätigungen und Berechtigungstexte; nur Benutzer mit der Berechtigung für kritische Übersetzungen dürfen sie ändern.',
        'no_links' => 'Übersetzungen dürfen keine Links enthalten; Links, die nicht im Quelltext stehen (URLs, „[Text](URL)“, mailto:), werden nicht akzeptiert.',
        'plural' => 'Die Pluralstruktur muss mit dem Quelltext übereinstimmen (Trennzeichen „|“ und Selektoren {n} / [n,m]). Erwartet: :expected',
    ],
];
