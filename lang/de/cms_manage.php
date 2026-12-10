<?php

/*
| İçerik paneli: menüler, karşılaştırma özellikleri ve plan/modül sayfaları (katalog profilleri) etiketleri.
*/

return [
    'menus' => [
        'model' => 'Menü',
        'plural' => 'Menüs',
        'items' => 'Menüeinträge',
        'location' => 'Position',
        'type' => 'Zieltyp',
        'target' => 'Ziel',
        'route_name' => 'Routenname',
        'url' => 'URL',
        'parent' => 'Übergeordneter Eintrag',
        'parent_hint' => 'Leer lassen für einen Eintrag auf oberster Ebene; es sind höchstens zwei Ebenen möglich.',
        'label' => 'Bezeichnung',
        'description' => 'Beschreibung',
        'icon' => 'Symbol',
        'icon_hint' => 'Beispiel: heroicon-o-bolt. Optional.',
        'image' => 'Bild',
        'image_hint' => 'Bild der hervorgehobenen Karte. Nur für Unterpunkte: Ein Eintrag mit Bild erscheint im Megamenü als Karte mit Titel, Beschreibung und Bild. Optional.',
        'is_cta' => 'Hervorgehobene Schaltfläche',
        'new_tab' => 'In neuem Tab öffnen',
    ],
    'features' => [
        'model' => 'Funktionsgruppe',
        'plural' => 'Vergleichsfunktionen',
        'rows' => 'Funktionszeilen',
        'row_label' => 'Funktionsname',
        'hint' => 'Hinweis',
        'module' => 'Verknüpftes Modul',
        'module_hint' => 'Bei gewähltem Modul stammen die Zellen automatisch aus der Tarif-Modul-Beziehung; keine manuellen Werte.',
        'cells' => 'Tarifwerte',
        'plan' => 'Tarif',
        'value' => 'Wert',
        'value_text' => 'Text',
    ],
    'profiles' => [
        'model' => 'Katalogprofil',
        'plural' => 'Tarif- und Modulseiten',
        'headline' => 'Überschrift',
        'tagline' => 'Slogan',
        'features' => 'Funktionen',
        'feature_title' => 'Funktionstitel',
        'feature_text' => 'Funktionstext',
        'subject' => 'Verknüpfter Datensatz',
        'subject_type' => 'Typ',
        'subject_name' => 'Tarif oder Modul',
        'subjects' => [
            'plan' => 'Tarif',
            'module' => 'Modul',
        ],
    ],
];
