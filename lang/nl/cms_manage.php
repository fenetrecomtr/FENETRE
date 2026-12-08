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
        'module_hint' => 'Bij een gekozen module komen de cellen automatisch uit de relatie tussen abonnement en module; geen handmatige waarden.',
        'cells' => 'Waarden per abonnement',
        'plan' => 'Abonnement',
        'value' => 'Waarde',
        'value_text' => 'Tekst',
    ],
    'profiles' => [
        'model' => 'Catalogusprofiel',
        'plural' => 'Abonnements- en modulepagina’s',
        'headline' => 'Kop',
        'tagline' => 'Slogan',
        'features' => 'Functies',
        'feature_title' => 'Functietitel',
        'feature_text' => 'Functietekst',
        'subject' => 'Gekoppeld record',
        'subject_type' => 'Type',
        'subject_name' => 'Abonnement of module',
        'subjects' => [
            'plan' => 'Abonnement',
            'module' => 'Module',
        ],
    ],
];
