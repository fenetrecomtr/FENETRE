<?php

/*
|--------------------------------------------------------------------------
| Arama (Laravel Scout)
|--------------------------------------------------------------------------
| Geliştirme ve testte `database` motoru (ek servis gerekmez); canlıda self-hosted Meilisearch (`SCOUT_DRIVER=meilisearch`).
| Meilisearch bu projede 7713 portunda çalışır (ERP örneğinin portuyla çakışmaz). Anahtar yalnız ortamdan okunur.
| Panel araması tek dizin kullanır: `search_documents` -> `panel_search` (bkz. `App\Models\Dashboard\SearchDocument`).
*/

return [

    'driver' => env('SCOUT_DRIVER', 'database'),

    /* Aynı Meilisearch örneğini paylaşan ortamları ayırmak için dizin ön eki. */
    'prefix' => env('SCOUT_PREFIX', ''),

    /* Varsayılan eşzamanlıdır (kuyruk işçisi olmayan barındırmada dizin güncel kalır); işçi çalışan kurulumda SCOUT_QUEUE=true ile kuyruğa alınır. */
    'queue' => env('SCOUT_QUEUE', false),

    'after_commit' => true,

    'chunk' => [
        'searchable' => 500,
        'unsearchable' => 500,
    ],

    'soft_delete' => false,

    'identify' => env('SCOUT_IDENTIFY', false),

    'meilisearch' => [
        'host' => env('MEILISEARCH_HOST', 'http://127.0.0.1:7713'),
        'key' => env('MEILISEARCH_KEY'),
        /* `php artisan scout:sync-index-settings` ile uygulanır. */
        'index-settings' => [
            'panel_search' => [
                'searchableAttributes' => ['search_text'],
                'filterableAttributes' => ['required_permission', 'entity_type', 'locale'],
                'sortableAttributes' => ['weight', 'source_updated_at'],
            ],
        ],
    ],

];
