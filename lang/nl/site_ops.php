<?php

/*
| Genel site işletimi: zamanlanmış yayın, form bildirimi (e-posta + panel) ve bakım komutları.
*/

return [
    'commands' => [
        'published' => ':published item(s) gepubliceerd, :failed mislukt.',
        'pruned' => ':forms formulierinzending(en) en :hits 404-tellerrij(en) verwijderd.',
        'hits_flushed' => 'Bezoekerstellers weggeschreven voor :count doorverwijzing(en).',
    ],
    'scheduled_failed' => [
        'title' => 'Geplande publicatie mislukt',
        'body' => '“:title” kon niet op tijd worden gepubliceerd: :reason',
    ],
    'mail' => [
        'subject' => '[:brand] Nieuwe inzending: :form',
        'title' => 'Nieuwe inzending: :form',
        'field' => 'Veld',
        'value' => 'Waarde',
        'reference' => 'Referentie: :reference',
        'intro' => 'Via uw website is een nieuwe inzending binnengekomen: :form.',
        'fields' => [
            'name' => 'Naam',
            'email' => 'E-mail',
            'phone' => 'Telefoon',
            'company' => 'Bedrijf',
            'subject' => 'Onderwerp',
            'received' => 'Ontvangen op',
            'language' => 'Taal',
            'source' => 'Bronpagina',
        ],
        'sections' => [
            'details' => 'Gegevens van de inzending',
            'message' => 'Bericht',
        ],
        'open' => 'Bekijken in het paneel',
        'reply_hint' => 'Als u op deze e-mail antwoordt, gaat uw antwoord rechtstreeks naar de afzender.',
        'notice' => 'Dit bericht is verzonden volgens de meldingsinstellingen voor formulieren van uw website.',
    ],
    'panel' => [
        'title' => 'Nieuwe inzending: :form',
        'body' => 'Referentie: :reference',
    ],
    'audit_links' => [
        'clean' => 'Geen kapotte interne links.',
        'found' => ':count kapotte interne link(s) gevonden.',
        'content' => 'Inhoud',
        'locale' => 'Taal',
        'link' => 'Link',
    ],
];
