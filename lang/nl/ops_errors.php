<?php

/*
| Teksten van de foutpagina’s (403, 404, 410, 419, 429, 500, 503 en de algemene 4xx/5xx-terugvalteksten). Titels in Title Case,
| meldingen als gewone zinnen. Geen enkele tekst bevat een merk, een domeinnaam of technische details.
*/

return [
    'reference' => 'Referentie',
    '403' => ['title' => 'Toegang Geweigerd', 'message' => 'U hebt geen toestemming om deze pagina te bekijken.'],
    '404' => ['title' => 'Pagina Niet Gevonden', 'message' => 'De gezochte pagina is niet gevonden of mogelijk verwijderd.'],
    '410' => ['title' => 'Inhoud Verwijderd', 'message' => 'De gezochte inhoud is definitief verwijderd en niet meer beschikbaar.'],
    '419' => ['title' => 'Sessie Verlopen', 'message' => 'Uw sessie is verlopen omdat de pagina te lang openstond. Ververs de pagina en probeer het opnieuw.'],
    '429' => ['title' => 'Te Veel Verzoeken', 'message' => 'U hebt in korte tijd te veel verzoeken verstuurd. Wacht even en probeer het opnieuw.'],
    '500' => ['title' => 'Er Is Iets Misgegaan', 'message' => 'Er is een onverwachte fout opgetreden bij het verwerken van uw verzoek. Blijft het probleem bestaan, geef dan de onderstaande referentie door aan de support.'],
    '503' => ['title' => 'Kort Onderhoud', 'message' => 'De dienst is momenteel niet beschikbaar. Probeer het zo meteen opnieuw.'],
    '4xx' => ['title' => 'Verzoek Niet Voltooid', 'message' => 'Uw verzoek kon niet worden verwerkt. Controleer de gegevens en probeer het opnieuw.'],
    '5xx' => ['title' => 'Serverfout', 'message' => 'De server kan uw verzoek momenteel niet afhandelen. Probeer het zo meteen opnieuw.'],
];
