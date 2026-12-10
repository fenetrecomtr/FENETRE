<?php

/*
| Medya klasör haritası etiketleri, tohum görsellerinin alternatif metinleri ve `site:media-relayout` çıktısı.
| Klasör haritasının kendisi `App\Support\Media\MediaFolders` sınıfındadır.
*/

return [
    'folders' => [
        'genel' => 'Allgemein',
        'marka' => 'Marke',
        'ikon' => 'Symbole',
        'kurumsal' => 'Unternehmen',
        'hizmetler' => 'Dienstleistungen',
        'erp-crm' => 'ERP und CRM',
        'referanslar' => 'Referenzen',
        'projeler' => 'Projekte',
        'blog' => 'Blog',
        'belgeler' => 'Dokumente',
    ],

    'command' => [
        'nothing' => 'Es gibt keine Medien zu verschieben; alle Datensätze liegen bereits in der Ordnerstruktur.',
        'collection' => 'Sammlung',
        'from' => 'Aktueller Pfad',
        'to' => 'Neuer Pfad',
        'meaningless' => ':count Datei hat einen Namen, der nur aus Ziffern besteht; laden Sie sie mit einem aussagekräftigen Namen erneut hoch.|:count Dateien haben Namen, die nur aus Ziffern bestehen; laden Sie sie mit einem aussagekräftigen Namen erneut hoch.',
        'dry_run' => ':count Datensatz wird verschoben. Führen Sie den Befehl mit --apply aus, um den Plan anzuwenden.|:count Datensätze werden verschoben. Führen Sie den Befehl mit --apply aus, um den Plan anzuwenden.',
        'applied' => ':count Datensatz wurde verschoben.|:count Datensätze wurden verschoben.',
    ],

    'alt' => [
        'logo' => 'Platzhalter-Logosymbol, das angezeigt wird, bis das Markenlogo hochgeladen ist',
        'share' => 'Standard-Teilen-Bild mit Logosymbol und Platzhalter-Textzeilen',
        'app_icon' => 'Quelle des App-Symbols mit Logosymbol auf einfarbigem Hintergrund',
        'company' => 'Schematische Darstellung von Teammitglied-Karten und Unternehmenskennzahlen',
        'setup' => 'Schematische Darstellung von Servereinheiten und einer abgeschlossenen Installationsprüfung',
        'migration' => 'Schematische Darstellung einer Tabelle, die in eine Systemdatensatzliste übernommen wird',
        'training' => 'Schematische Darstellung einer Schulungstafel mit Schritten und Teilnehmern',
        'support' => 'Schematische Darstellung einer Support-Unterhaltung und einer Ticketkarte',
        'reference_retail' => 'Schematische Darstellung einer Kundenreferenz-Karte für ein Handelsunternehmen mit Zitat und drei Kennzahlen',
        'reference_manufacturing' => 'Schematische Darstellung einer Kundenreferenz-Karte für einen Hersteller mit Zitat und drei Kennzahlen',
        'reference_services' => 'Schematische Darstellung einer Kundenreferenz-Karte für ein Dienstleistungsunternehmen mit Zitat und drei Kennzahlen',
        'project_rollout' => 'Schematische Darstellung eines Projektzeitplans aus gestaffelten Balken',
        'project_data_migration' => 'Schematische Darstellung eines Fortschrittsrings und der Migrationsphasen',
        'project_integration' => 'Schematische Darstellung eines zentralen Systems, das mit sechs weiteren Systemen verbunden ist',
    ],
];
