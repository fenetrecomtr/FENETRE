<?php

return [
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
        'notified_soon' => '{0} security.txt verloopt binnenkort; er is geen beheerder op de hoogte gebracht.|{1} security.txt verloopt binnenkort; :count beheerder is op de hoogte gebracht.|[2,*] security.txt verloopt binnenkort; :count beheerders zijn op de hoogte gebracht.',
        'notified_expired' => '{0} security.txt is verlopen; er is geen beheerder op de hoogte gebracht.|{1} security.txt is verlopen; :count beheerder is op de hoogte gebracht.|[2,*] security.txt is verlopen; :count beheerders zijn op de hoogte gebracht.',
    ],
];
