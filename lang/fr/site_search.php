<?php

/*
| Site araması: sonuç sayfası ve arama formu metinleri, arama durumu, tür etiketleri, dizin komutu çıktısı ve llms.txt bölüm başlıkları.
*/

return [
    'status' => '{0} Aucun résultat|{1} 1 résultat|[2,*] :count résultats',
    'types' => [
        'page' => 'Pages',
        'post' => 'Articles',
        'catalog' => 'Modules et offres',
        'faq' => 'Questions fréquentes',
    ],
    'form' => [
        'label' => 'Rechercher sur le site',
        'placeholder' => 'Rechercher des pages, articles, modules ou questions…',
        'submit' => 'Rechercher',
    ],
    // Komut paletinin boş sorguda gösterdiği hedeflerin grup başlığı (hedefler panel menüsünden gelir).
    'suggestions' => 'Pages suggérées',
    'filters' => [
        'label' => 'Types de résultats',
        'all' => 'Tous',
    ],
    'results' => [
        'show_all' => 'Tout afficher (:count)',
        'pagination' => 'Pages des résultats de recherche',
    ],
    'idle' => [
        'title' => 'Que recherchez-vous ?',
        'description' => 'Vous pouvez rechercher dans les pages, les articles, les modules, les offres et la foire aux questions.',
    ],
    'too_short' => [
        'title' => 'Recherche trop courte',
        'description' => 'Saisissez au moins :min caractères pour lancer la recherche.',
    ],
    'empty' => [
        'title' => 'Aucun résultat trouvé',
        'description' => 'Aucun contenu ne correspond à votre recherche. Vérifiez l’orthographe ou essayez des termes plus généraux. Vous pouvez aussi parcourir les pages ci-dessous.',
    ],
    'console' => [
        'done' => 'Index de recherche reconstruit : :count document.|Index de recherche reconstruit : :count documents.',
        'failed' => 'L’index de recherche n’a pas pu être reconstruit : :reason',
    ],
    // llms.txt bölüm başlıkları (site içeriği kaynakları).
    'llms' => [
        'pages' => 'Pages',
        'posts' => 'Blog',
        'faq' => 'Foire aux questions',
    ],
];
