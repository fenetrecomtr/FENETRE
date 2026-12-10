<?php

/*
| İçerik paneli: menüler, karşılaştırma özellikleri ve plan/modül sayfaları (katalog profilleri) etiketleri.
*/

return [
    'menus' => [
        'model' => 'Menu',
        'plural' => 'Menus',
        'items' => 'Éléments du menu',
        'location' => 'Emplacement',
        'type' => 'Type de cible',
        'target' => 'Cible',
        'route_name' => 'Nom de la route',
        'url' => 'URL',
        'parent' => 'Élément parent',
        'parent_hint' => 'Laissez vide pour un élément de premier niveau ; deux niveaux au maximum.',
        'label' => 'Libellé',
        'description' => 'Description',
        'icon' => 'Icône',
        'icon_hint' => 'Exemple : heroicon-o-bolt. Facultatif.',
        'image' => 'Image',
        'image_hint' => 'Image de la carte mise en avant. Réservée aux sous-éléments : un élément avec image apparaît dans le méga-menu comme une carte avec titre, description et image. Facultatif.',
        'is_cta' => 'Bouton mis en avant',
        'new_tab' => 'Ouvrir dans un nouvel onglet',
    ],
    'features' => [
        'model' => 'Groupe de fonctionnalités',
        'plural' => 'Fonctionnalités comparées',
        'rows' => 'Lignes de fonctionnalités',
        'row_label' => 'Nom de la fonctionnalité',
        'hint' => 'Indication',
        'module' => 'Module lié',
        'module_hint' => 'Si un module est choisi, les cellules proviennent automatiquement de la relation offre-module ; aucune valeur manuelle.',
        'cells' => 'Valeurs par offre',
        'plan' => 'Offre',
        'value' => 'Valeur',
        'value_text' => 'Texte',
    ],
    'profiles' => [
        'model' => 'Profil du catalogue',
        'plural' => 'Pages des offres et modules',
        'headline' => 'Titre',
        'tagline' => 'Accroche',
        'features' => 'Fonctionnalités',
        'feature_title' => 'Titre de la fonctionnalité',
        'feature_text' => 'Texte de la fonctionnalité',
        'subject' => 'Enregistrement lié',
        'subject_type' => 'Type',
        'subject_name' => 'Offre ou module',
        'subjects' => [
            'plan' => 'Offre',
            'module' => 'Module',
        ],
    ],
];
