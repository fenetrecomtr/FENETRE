<?php

/*
| Blog du site public : index, pages de catégorie, d’étiquette et d’auteur, et page d’article. Le contenu des articles se trouve dans les traductions du CMS.
*/

return [
    'index' => [
        'eyebrow' => 'Guides et notes',
        'note' => 'Leçons tirées de la pratique.',
    ],
    'scene' => [
        'post1' => 'ERP et CRM réunis',
        'topic1' => 'Guides pratiques',
        'post2' => 'Marges multidevises',
        'topic2' => 'Notes sur les prix et la vente',
        'post3' => 'Mises à jour en un clic',
        'topic3' => 'Actualités produit et versions',
    ],
    'feed' => [
        'title' => 'Tous les articles',
    ],
    'filters' => [
        'label' => 'Catégories',
        'all' => 'Tous',
    ],
    'empty' => [
        'title' => 'Aucun article pour le moment',
        'text' => 'Aucun article n’est encore publié ici. Revenez un peu plus tard.',
    ],
    'pagination' => [
        'label' => 'Pages d’articles',
    ],
    'term' => [
        'category' => 'Catégorie',
        'tag' => 'Étiquette',
        'author' => 'Auteur',
        'category_description' => '{0,1} :count article dans la catégorie :name.|[2,*] :count articles dans la catégorie :name.',
        'tag_description' => '{0,1} :count article avec l’étiquette :name.|[2,*] :count articles avec l’étiquette :name.',
        'author_description' => '{0,1} :count article de :name.|[2,*] :count articles de :name.',
        'post_count' => '{0,1} :count article|[2,*] :count articles',
    ],
    'author' => [
        'heading' => 'À propos de l’auteur',
        'all_posts' => 'Tous les articles de :name',
    ],
    'post_nav' => [
        'label' => 'Navigation des articles',
        'previous' => 'Article précédent',
        'next' => 'Article suivant',
    ],
    'related' => [
        'title' => 'Articles liés',
    ],
    'share' => [
        'label' => 'Partager',
        'on_network' => 'Partager sur :network',
        'email' => 'E-mail',
        'by_email' => 'Partager par e-mail',
    ],
    'latest_posts' => [
        'title' => 'Derniers articles',
        'all' => 'Tous les articles',
    ],
];
