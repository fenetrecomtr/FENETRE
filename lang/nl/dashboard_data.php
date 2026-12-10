<?php

/*
| Teksten van de datalaag van het dashboard: beveiligingsmeldingen, validatieberichten voor voorkeuren en uitvoer van opdrachten.
| UI-titels en zinnen volgen de gangbare Nederlandse spelling.
*/

return [

    'security' => [
        'checks' => [
            'security_txt' => [
                'title' => 'Geldigheid van security.txt',
                'disabled' => 'security.txt is niet gepubliceerd; beveiligingsonderzoekers kunnen u niet bereiken.',
                'missing_expires' => 'In het bestand security.txt ontbreekt het verplichte veld “Expires”.',
                'expired' => 'security.txt is verlopen op :date en wordt niet meer geserveerd.',
                'expiring' => 'security.txt verloopt over :days dag (:date). Verleng de geldigheid.|security.txt verloopt over :days dagen (:date). Verleng de geldigheid.',
            ],
            'signing_key' => [
                'title' => 'Licentie-ondertekeningssleutel',
                'no_active_key' => 'Er zijn actieve licenties, maar er is geen actieve ondertekeningssleutel.',
                'rotation_due' => 'De actieve ondertekeningssleutel is al :days dag in gebruik en er is geen volgende sleutel gereed. Plan een sleutelrotatie.|De actieve ondertekeningssleutel is al :days dagen in gebruik en er is geen volgende sleutel gereed. Plan een sleutelrotatie.',
            ],
            'admin_mfa' => [
                'title' => 'Meerfactorauthenticatie van beheerders',
                'uncovered' => 'Voor :count beheerdersaccount is geen meerfactorauthenticatie ingesteld.|Voor :count beheerdersaccounts is geen meerfactorauthenticatie ingesteld.',
            ],
            'failed_logins' => [
                'title' => 'Mislukte inlogpogingen',
                'spike' => 'In het afgelopen uur is :count poging met een onjuist wachtwoord gedaan.|In het afgelopen uur zijn :count pogingen met een onjuist wachtwoord gedaan.',
            ],
            'locked_accounts' => [
                'title' => 'Vergrendelde accounts',
                'locked' => ':count beheerdersaccount is momenteel vergrendeld.|:count beheerdersaccounts zijn momenteel vergrendeld.',
            ],
            'unsigned_release' => [
                'title' => 'Niet-ondertekende releases',
                'unsigned' => 'Bij :count gepubliceerde release ontbreekt de controlesom of handtekening; clients kunnen het pakket niet verifiëren.|Bij :count gepubliceerde releases ontbreekt de controlesom of handtekening; clients kunnen het pakket niet verifiëren.',
            ],
            'failed_jobs' => [
                'title' => 'Mislukte achtergrondtaken',
                'failed' => 'In de afgelopen 24 uur is :count achtergrondtaak mislukt.|In de afgelopen 24 uur zijn :count achtergrondtaken mislukt.',
            ],
            'realtime' => [
                'title' => 'Realtimeverbinding',
                'unreachable' => 'De realtimeserver (poort :port) is onbereikbaar; panelen worden via polling bijgewerkt.',
            ],
            'search' => [
                'title' => 'Zoekmachine',
                'unreachable' => 'De geavanceerde zoekmachine is onbereikbaar; zoeken gebruikt tijdelijk de database-engine.',
            ],
            'debug_mode' => [
                'title' => 'Debugmodus',
                'enabled' => 'De debugmodus staat aan in productie; uitgebreide foutpagina’s kunnen interne informatie lekken.',
            ],
        ],
    ],

    'preferences' => [
        'version_conflict' => 'De indeling is in een ander tabblad gewijzigd. Vernieuw de pagina en probeer het opnieuw.',
        'unknown_widget' => 'Ongeldige widgetselectie.',
        'not_hideable' => 'Deze widget kan niet worden verborgen.',
        'invalid_span' => 'Ongeldige widgetbreedte.',
    ],

    'commands' => [
        'snapshot_done' => 'Dagelijkse meetwaardegeschiedenis weggeschreven (:count nieuwe rij).|Dagelijkse meetwaardegeschiedenis weggeschreven (:count nieuwe rijen).',
        'warm_done' => 'Dashboardcache opgewarmd.',
        'prune_done' => 'Opgeschoond: :dismissals uitstelmeldingen, :recent rijen met recente items.',
    ],

];
