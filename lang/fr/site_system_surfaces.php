<?php

/*
| Surfaces système du site public : zone d’aide des pages d’erreur (recherche, rubriques principales, actions) et page hors ligne.
| Les titres et messages d’erreur se trouvent dans `ops_errors`, les textes d’e-mail dans `site_ops.mail`.
*/

return [
    'errors' => [
        'status_label' => 'Code d’erreur',
        'home' => 'Retour à l’accueil',
        'retry' => 'Réessayer',
        'search_title' => 'Rechercher sur le site',
        'search_label' => 'Terme de recherche',
        'search_placeholder' => 'Que cherchiez-vous ?',
        'search_submit' => 'Rechercher',
        'sections_title' => 'Rubriques principales',
        'sections_hint' => 'Ces rubriques vous mènent à ce dont vous avez besoin.',
    ],
    'offline' => [
        'title' => 'Aucune connexion',
        'body' => 'Vous semblez être hors ligne. Cette page s’actualise d’elle-même dès que la connexion revient ; vous pouvez aussi réessayer maintenant.',
        'retry' => 'Réessayer',
    ],
];
