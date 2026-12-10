<?php

/*
| Site araması: sonuç sayfası ve arama formu metinleri, arama durumu, tür etiketleri, dizin komutu çıktısı ve llms.txt bölüm başlıkları.
*/

return [
    'status' => '{0} No results|{1} 1 result|[2,*] :count results',
    'types' => [
        'page' => 'Pages',
        'post' => 'Posts',
        'catalog' => 'Modules and Plans',
        'faq' => 'Frequently Asked Questions',
    ],
    'form' => [
        'label' => 'Search the Site',
        'placeholder' => 'Search pages, posts, modules or questions…',
        'submit' => 'Search',
    ],
    // Komut paletinin boş sorguda gösterdiği hedeflerin grup başlığı (hedefler panel menüsünden gelir).
    'suggestions' => 'Suggested Pages',
    'filters' => [
        'label' => 'Result Types',
        'all' => 'All',
    ],
    'results' => [
        'show_all' => 'Show All (:count)',
        'pagination' => 'Search Results Pages',
    ],
    'idle' => [
        'title' => 'What Are You Looking For?',
        'description' => 'You can search pages, posts, modules, plans and frequently asked questions.',
    ],
    'too_short' => [
        'title' => 'Search Is Too Short',
        'description' => 'Type at least :min characters to search.',
    ],
    'empty' => [
        'title' => 'No Results Found',
        'description' => 'Nothing matches your search. Check the spelling or try more general words. You can also browse the pages below.',
    ],
    'console' => [
        'done' => 'Search index rebuilt: :count document.|Search index rebuilt: :count documents.',
        'failed' => 'The search index could not be rebuilt: :reason',
    ],
    // llms.txt bölüm başlıkları (site içeriği kaynakları).
    'llms' => [
        'pages' => 'Pages',
        'posts' => 'Blog',
        'faq' => 'Frequently Asked Questions',
    ],
];
