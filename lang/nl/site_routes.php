<?php

/*
| Genel site: yol dizini komut çıktısı.
*/

return [
    'actions' => [
        'rebuild' => 'URL’s opnieuw opbouwen',
        'rebuild_heading' => 'Website-URL’s opnieuw opbouwen?',
        'rebuild_description' => 'Alle URL’s van pagina’s, berichten en profielen worden opnieuw berekend volgens de huidige URL-regels. Gewijzigde oude URL’s verwijzen permanent (301) door naar de nieuwe; de inhoud verandert niet.',
        'rebuild_failed' => 'De URL’s konden niet opnieuw worden opgebouwd: :message',
    ],
    'commands' => [
        'routes_rebuilt' => 'Routeindex opnieuw opgebouwd: :count huidige route.|Routeindex opnieuw opgebouwd: :count huidige routes.',
    ],
];
