<?php

return [
    'title' => 'Gestion des Traductions',
    'heading' => 'Gestion des Traductions',
    'columns' => [
        'group' => 'Fichier',
        'key' => 'Clé',
    ],
    'status' => [
        'missing' => 'Manquante',
        'overridden' => 'Modifiée',
    ],
    'stats' => [
        'missing' => ':locale : :count manquante(s)',
        'complete' => ':locale : complet',
    ],
    'filters' => [
        'group' => 'Fichier',
        'missing_locale' => 'Langue avec traduction manquante',
        'any_missing' => 'Manquante dans une langue quelconque',
        'overridden' => 'Modifiées uniquement',
    ],
    'actions' => [
        'edit' => 'Modifier',
        'edit_heading' => 'Modifier la traduction',
        'revert' => 'Revenir à la valeur du fichier',
        'revert_heading' => 'Revenir à la valeur du fichier ?',
        'revert_description' => 'Toutes les valeurs saisies dans le panneau pour cette clé sont supprimées ; les valeurs des fichiers de langue s’appliquent de nouveau.',
        'export' => 'Exporter',
        'export_scope' => 'Périmètre',
        'export_overrides' => 'Modifications du panneau uniquement',
        'export_all' => 'Toutes les traductions',
    ],
    'form' => [
        'key' => 'Clé',
        'file_value' => 'Valeur du fichier : :value',
        'hint' => 'Laisser un champ vide ou saisir la valeur du fichier rétablit la valeur du fichier. Les variables (p. ex. :name) doivent être conservées telles quelles.',
    ],
    'notifications' => [
        'saved' => 'Traduction enregistrée.',
        'reverted' => 'Valeur du fichier rétablie.',
    ],
    'validation' => [
        'placeholders' => 'Les variables doivent correspondre au texte source. Attendu : :expected',
        'too_long' => 'Une traduction ne peut pas dépasser :max caractères.',
        'readonly_group' => 'Ce groupe de traductions (:group) contient des messages de sécurité et ne peut pas être modifié depuis le panneau.',
        'no_html' => 'Une traduction doit être du texte brut ; les caractères « < » et « > » ne sont pas autorisés.',
        'critical_group' => 'Ce groupe de traductions (:group) contient des textes critiques (e-mails, confirmations, autorisations) ; seuls les utilisateurs disposant de l’autorisation sur les traductions critiques peuvent le modifier.',
        'no_links' => 'Les traductions ne peuvent pas contenir de liens ; les liens absents du texte source (URL, « [texte](url) », mailto:) sont refusés.',
        'plural' => 'La structure du pluriel doit correspondre au texte source (séparateurs « | » et sélecteurs {n} / [n,m]). Attendu : :expected',
    ],
];
