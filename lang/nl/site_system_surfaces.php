<?php

/*
| Systeemoppervlakken van de openbare website: hulpgedeelte op foutpagina’s (zoeken, hoofdonderdelen, acties) en offlinepagina.
| Foutentitels en -meldingen staan in `ops_errors`, e-mailteksten in `site_ops.mail`.
*/

return [
    'errors' => [
        'status_label' => 'Foutcode',
        'home' => 'Terug naar de startpagina',
        'retry' => 'Opnieuw proberen',
        'search_title' => 'Zoeken op de website',
        'search_label' => 'Zoekterm',
        'search_placeholder' => 'Wat zocht u?',
        'search_submit' => 'Zoeken',
        'sections_title' => 'Hoofdonderdelen',
        'sections_hint' => 'Via deze onderdelen vindt u wat u nodig hebt.',
    ],
    'offline' => [
        'title' => 'Geen verbinding',
        'body' => 'U lijkt offline te zijn. Deze pagina ververst vanzelf zodra de verbinding terug is; u kunt het ook nu opnieuw proberen.',
        'retry' => 'Opnieuw proberen',
    ],
];
