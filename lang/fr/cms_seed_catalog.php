<?php

/*
| Katalog tohum metinleri (plan özetleri) ve tohum yenileme komutunun (`site:seed-refresh`) çıktı metinleri.
*/

return [
    'plans' => [
        'starter' => 'Pour les petites équipes qui veulent réunir ventes, stock et finances de base.',
        'business' => 'Pour les entreprises en croissance qui ont aussi besoin de comptabilité et de gestion de projet.',
        'enterprise' => 'Pour les organisations aux besoins étendus, ressources humaines et automatisation comprises.',
    ],
    'matrix' => ['group' => 'Modules'],
    'refresh' => [
        'description' => 'Actualise les anciennes images d’exemple et les pages d’exemple non modifiées (par défaut : simulation)',
        'nothing' => 'Aucun ancien contenu d’exemple à actualiser.',
        'dry_run' => ':count modification prévue. Ajoutez --apply pour l’appliquer.|:count modifications prévues. Ajoutez --apply pour les appliquer.',
        'applied' => ':count modification appliquée.|:count modifications appliquées.',
        'kind' => 'Type',
        'target' => 'Cible',
        'art' => 'Image',
        'page' => 'Page',
        'plan' => 'Description de l’offre',
        'legal' => 'Page légale',
        'pricing' => 'Texte tarifaire',
        'matrix' => 'Ligne de comparaison',
        'link' => 'Lien obsolète',
    ],
];
