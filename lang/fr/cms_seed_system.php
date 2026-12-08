<?php

/*
| System page search metadata seed: the search result title and description for the pricing, comparison, module, blog,
| contact, FAQ and legal pages. `CmsSystemPagesSeoSeeder` writes it on first install; afterwards it is edited in the panel.
*/

return [
    'pages' => [
        'pricing' => [
            'title' => 'Tarifs et formules',
            'description' => 'Comparez les prix des formules en facturation mensuelle ou annuelle, en livre turque, dollar et euro. Ajoutez seulement les modules utiles.',
        ],
        'compare' => [
            'title' => 'Comparer les formules',
            'description' => 'Voyez dans un seul tableau les différences entre les formules (utilisateurs, modules, assistance, mises à jour) et choisissez la bonne licence.',
        ],
        'modules_index' => [
            'title' => 'Modules ERP et CRM',
            'description' => 'Découvrez les modules production, terrain, ressources humaines, comptabilité, automatisation et projets, et n’ajoutez que ce dont vous avez besoin.',
        ],
        'blog_index' => [
            'title' => 'Blog, guides ERP et CRM',
            'description' => 'Des guides pratiques et des actualités produit sur les logiciels ERP et CRM, la licence, les mises à jour sûres et le travail avec plusieurs devises.',
        ],
        'contact' => [
            'title' => 'Contact',
            'description' => 'Écrivez-nous ou appelez-nous pour toute question, démonstration ou demande de devis. Cette page indique nos horaires, notre adresse et l’itinéraire.',
        ],
        'search' => [
            'title' => 'Recherche',
            'description' => 'Recherchez dans les pages, les articles de blog et les modules du site pour trouver rapidement le contenu qui répond à votre question.',
        ],
        'faq' => [
            'title' => 'Questions fréquentes',
            'description' => 'Lisez les réponses aux questions les plus courantes sur l’installation, la licence, les mises à jour, la sécurité, l’assistance et le paiement.',
        ],
        'privacy' => [
            'title' => 'Politique de confidentialité',
            'description' => 'Découvrez pourquoi nous collectons des données personnelles, combien de temps nous les conservons et comment exercer vos droits.',
        ],
        'terms' => [
            'title' => 'Conditions d’utilisation',
            'description' => 'Lisez les conditions applicables à l’utilisation du site et de nos services, l’étendue de la licence et les responsabilités de chaque partie.',
        ],
        'cookies' => [
            'title' => 'Politique relative aux cookies',
            'description' => 'Découvrez quels cookies ce site utilise, à quoi ils servent et comment modifier vos préférences.',
        ],
        'kvkk' => [
            'title' => 'Notice d’information KVKK',
            'description' => 'Cette notice explique comment vos données sont traitées selon la loi turque n° 6698 sur la protection des données personnelles, et vos droits.',
        ],
    ],
];
