<?php

return [
    'validation' => [
        'jsonld_context' => 'Gestructureerde gegevens: @context mag alleen schema.org zijn.',
        'contact_invalid' => 'De contactwaarde moet een geldig e-mailadres, telefoonnummer of https-URL zijn en mag geen regeleinden of spaties bevatten.',
    ],
    'security_expiry' => [
        'soon' => [
            'title' => 'security.txt verloopt binnenkort',
            'body' => 'Het bestand security.txt verloopt op :date. Vernieuw het op de pagina SEO-instellingen zodat het gepubliceerd blijft.',
        ],
        'expired' => [
            'title' => 'security.txt is verlopen',
            'body' => 'Het bestand security.txt is verlopen op :date en wordt niet meer gepubliceerd. Voer op de pagina SEO-instellingen een nieuwe datum in.',
        ],
    ],
    'command' => [
        'disabled' => 'security.txt is niet ingeschakeld; er valt niets te controleren.',
        'ok' => 'De vervaldatum van security.txt ligt ver genoeg in de toekomst.',
        'notified_soon' => 'security.txt verloopt binnenkort; :count beheerders zijn op de hoogte gebracht.',
        'notified_expired' => 'security.txt is verlopen; :count beheerders zijn op de hoogte gebracht.',
    ],
];
