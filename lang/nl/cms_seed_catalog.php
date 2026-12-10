<?php

/*
| Katalog tohum metinleri (plan özetleri) ve tohum yenileme komutunun (`site:seed-refresh`) çıktı metinleri.
*/

return [
    'plans' => [
        'starter' => 'Voor kleine teams die verkoop, voorraad en basisfinanciën op één plek willen.',
        'business' => 'Voor groeiende bedrijven die ook boekhouding en projectbeheer nodig hebben.',
        'enterprise' => 'Voor organisaties met brede behoeften, inclusief HR en automatisering.',
    ],
    'matrix' => ['group' => 'Modules'],
    'refresh' => [
        'description' => 'Vernieuwt oude voorbeeldafbeeldingen en ongewijzigde voorbeeldpagina’s (standaard: proefrun)',
        'nothing' => 'Er is geen oude voorbeeldinhoud om te vernieuwen.',
        'dry_run' => ':count wijziging gepland. Voeg --apply toe om die toe te passen.|:count wijzigingen gepland. Voeg --apply toe om ze toe te passen.',
        'applied' => ':count wijziging toegepast.|:count wijzigingen toegepast.',
        'kind' => 'Soort',
        'target' => 'Doel',
        'art' => 'Afbeelding',
        'page' => 'Pagina',
        'plan' => 'Pakketomschrijving',
        'legal' => 'Juridische pagina',
        'pricing' => 'Prijstekst',
        'matrix' => 'Vergelijkingsregel',
        'link' => 'Verouderde link',
    ],
];
