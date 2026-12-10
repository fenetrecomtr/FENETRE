<?php

/*
| İçerik paneli: menüler, karşılaştırma özellikleri ve plan/modül sayfaları (katalog profilleri) etiketleri.
*/

return [
    'menus' => [
        'model' => 'Menu',
        'plural' => 'Menu’s',
        'items' => 'Menu-items',
        'location' => 'Locatie',
        'type' => 'Doeltype',
        'target' => 'Doel',
        'route_name' => 'Routenaam',
        'url' => 'URL',
        'parent' => 'Bovenliggend item',
        'parent_hint' => 'Laat leeg voor een item op het hoogste niveau; maximaal twee niveaus.',
        'label' => 'Label',
        'description' => 'Beschrijving',
        'icon' => 'Pictogram',
        'icon_hint' => 'Voorbeeld: heroicon-o-bolt. Optioneel.',
        'image' => 'Afbeelding',
        'image_hint' => 'Afbeelding van de uitgelichte kaart. Alleen voor subitems: een item met afbeelding verschijnt in het megamenu als kaart met titel, beschrijving en afbeelding. Optioneel.',
        'is_cta' => 'Gemarkeerde knop',
        'new_tab' => 'Openen in nieuw tabblad',
    ],
    'features' => [
        'model' => 'Functiegroep',
        'plural' => 'Vergelijkingsfuncties',
        'rows' => 'Functierijen',
        'row_label' => 'Functienaam',
        'hint' => 'Hint',
        'module' => 'Gekoppelde module',
        'module_hint' => 'Bij een gekozen module komen de cellen automatisch uit de relatie tussen pakket en module; geen handmatige waarden.',
        'cells' => 'Waarden per pakket',
        'plan' => 'Pakket',
        'value' => 'Waarde',
        'value_text' => 'Tekst',
    ],
    'profiles' => [
        'model' => 'Catalogusprofiel',
        'plural' => 'Pakket- en modulepagina’s',
        'headline' => 'Kop',
        'tagline' => 'Slogan',
        'features' => 'Functies',
        'feature_title' => 'Functietitel',
        'feature_text' => 'Functietekst',
        'subject' => 'Gekoppeld record',
        'subject_type' => 'Type',
        'subject_name' => 'Pakket of module',
        'subjects' => [
            'plan' => 'Pakket',
            'module' => 'Module',
        ],
    ],
];
