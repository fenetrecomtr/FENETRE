<?php

/*
| Site araması: sonuç sayfası ve arama formu metinleri, arama durumu, tür etiketleri, dizin komutu çıktısı ve llms.txt bölüm başlıkları.
*/

return [
    'status' => '{0} Geen resultaten|{1} 1 resultaat|[2,*] :count resultaten',
    'types' => [
        'page' => 'Pagina’s',
        'post' => 'Artikelen',
        'catalog' => 'Modules en pakketten',
        'faq' => 'Veelgestelde vragen',
    ],
    'form' => [
        'label' => 'Zoeken op de site',
        'placeholder' => 'Zoek pagina’s, artikelen, modules of vragen…',
        'submit' => 'Zoeken',
    ],
    // Komut paletinin boş sorguda gösterdiği hedeflerin grup başlığı (hedefler panel menüsünden gelir).
    'suggestions' => 'Voorgestelde pagina’s',
    'filters' => [
        'label' => 'Resultaattypen',
        'all' => 'Alles',
    ],
    'results' => [
        'show_all' => 'Alles tonen (:count)',
        'pagination' => 'Pagina’s met zoekresultaten',
    ],
    'idle' => [
        'title' => 'Waar bent u naar op zoek?',
        'description' => 'U kunt zoeken in pagina’s, artikelen, modules, pakketten en veelgestelde vragen.',
    ],
    'too_short' => [
        'title' => 'Zoekopdracht te kort',
        'description' => 'Typ minstens :min tekens om te zoeken.',
    ],
    'empty' => [
        'title' => 'Geen resultaten gevonden',
        'description' => 'Er is geen inhoud die bij uw zoekopdracht past. Controleer de spelling of probeer algemenere woorden. U kunt ook de onderstaande pagina’s bekijken.',
    ],
    'console' => [
        'done' => 'Zoekindex opnieuw opgebouwd: :count document.|Zoekindex opnieuw opgebouwd: :count documenten.',
        'failed' => 'De zoekindex kon niet opnieuw worden opgebouwd: :reason',
    ],
    // llms.txt bölüm başlıkları (site içeriği kaynakları).
    'llms' => [
        'pages' => 'Pagina’s',
        'posts' => 'Blog',
        'faq' => 'Veelgestelde vragen',
    ],
];
