<?php

/*
| Live-statusoverzicht en openbare statuspagina: teksten voor pagina, incidenten, abonnementen, e-mail en beheer.
*/

return [
    'status' => [
        'operational' => 'Operationeel',
        'degraded' => 'Verminderde prestaties',
        'partial_outage' => 'Gedeeltelijke storing',
        'major_outage' => 'Ernstige storing',
        'maintenance' => 'In onderhoud',
    ],
    'page' => [
        'title' => 'Systeemstatus',
        'description' => 'Actuele status van de diensten van :site, storingshistorie van de afgelopen 90 dagen en onderhoudsaankondigingen.',
    ],
    'maintenance' => [
        'generic' => 'Er wordt gepland onderhoud uitgevoerd om onze diensten te verbeteren.',
        'title' => 'Gepland onderhoud',
    ],
    'incident' => [
        'titles' => [
            'down' => 'Dienstonderbreking',
            'degraded' => 'Verminderde prestaties',
            'stale' => 'Verbindingsprobleem bij dienst',
            'flapping' => 'Instabiel gedrag van dienst',
            'up' => 'Incident bij dienst',
            'pending' => 'Incident bij dienst',
            'paused' => 'Incident bij dienst',
            'maintenance' => 'Onderhoudswerkzaamheden',
        ],
        'stages' => [
            'investigating' => 'In onderzoek',
            'identified' => 'Oorzaak gevonden',
            'monitoring' => 'Wordt gemonitord',
            'resolved' => 'Opgelost',
        ],
        'kinds' => [
            'investigating' => 'In onderzoek',
            'identified' => 'Oorzaak gevonden',
            'monitoring' => 'Wordt gemonitord',
            'resolved' => 'Opgelost',
            'note' => 'Opmerking',
        ],
    ],
    'mail' => [
        'subject' => [
            'confirm' => 'Bevestig uw abonnement op de statuspagina van :site',
            'incident_published' => ':site: nieuw incident gemeld',
            'incident_update' => ':site: update over een incident',
            'incident_resolved' => ':site: incident opgelost',
            'maintenance' => ':site: aankondiging van gepland onderhoud',
        ],
        'heading' => [
            'confirm' => 'Statusmeldingen van :site',
            'incident_published' => 'Er is een nieuw incident gemeld',
            'incident_update' => 'Een incident is bijgewerkt',
            'incident_resolved' => 'Een incident is opgelost',
            'maintenance' => 'Aankondiging van gepland onderhoud',
        ],
        'confirm_body' => 'We hebben een verzoek ontvangen om u te abonneren op de statusmeldingen van :site. Klik op de knop hieronder om uw abonnement te starten.',
        'confirm_button' => 'Abonnement bevestigen',
        'confirm_ignore' => 'Heeft u dit verzoek niet gedaan, dan kunt u deze e-mail negeren. Zolang u niet bevestigt, ontvangt u geen meldingen.',
        'view_incident' => 'Incidentdetails bekijken',
        'view_status' => 'Statuspagina bekijken',
        'footer' => 'U ontvangt dit bericht omdat u zich hebt geabonneerd op de statuspagina van :site.',
        'unsubscribe' => 'Afmelden',
    ],
    'components' => [
        'license_api' => [
            'name' => 'Licentie-API',
            'description' => 'Dienst voor het activeren en controleren van licenties.',
        ],
        'update_delivery' => [
            'name' => 'Updatelevering',
            'description' => 'Downloads van nieuwe releasepakketten.',
        ],
        'website' => [
            'name' => 'Website',
            'description' => 'De openbare website en het klantgedeelte.',
        ],
        'support' => [
            'name' => 'Support',
            'description' => 'Supporttickets en e-mailcommunicatie.',
        ],
    ],
    'groups' => [
        'platform' => 'Platformdiensten',
    ],
    'checks' => [
        'LicenseApiCheck' => 'Controle van de licentie-API',
        'UpdateDeliveryCheck' => 'Controle van de updatelevering',
        'WebsiteCheck' => 'Controle van de website',
        'SupportCheck' => 'Controle van de support',
    ],
    'console' => [
        'refreshed' => 'Onderdelen van de statuspagina beoordeeld; gewijzigd: :changed.',
    ],
    'panel' => [
        'live' => [
            'navigation' => 'Live statusoverzicht',
            'title' => 'Live statusoverzicht',
            'description' => 'Wordt bijgewerkt zodra een installatie van status verandert; bij een verbroken verbinding schakelt het overzicht automatisch over op periodiek opvragen.',
            'connected' => 'Live',
            'polling' => 'Wordt vernieuwd (:seconds s)',
            'strip_label' => 'Statusoverzicht',
            'attention' => 'Aandacht vereist',
            'open_incidents' => 'Openstaande incidenten: :count',
            'all_clear' => 'Geen enkele installatie vraagt om aandacht.',
            'feed' => 'Laatste statuswijzigingen',
            'feed_empty' => 'Er zijn nog geen statuswijzigingen vastgelegd.',
        ],
        'components' => [
            'model' => 'Statusonderdeel',
            'plural' => 'Statusonderdelen',
            'none' => 'Geen',
            'sections' => [
                'content' => 'Inhoud',
                'behavior' => 'Gedrag',
            ],
            'fields' => [
                'name' => 'Naam',
                'description' => 'Beschrijving',
                'key' => 'Sleutel',
                'group_key' => 'Groep',
                'sort' => 'Volgorde',
                'check_class' => 'Interne controle',
                'status_override' => 'Handmatige status',
                'is_public' => 'Tonen op de statuspagina',
                'state' => 'Controleresultaat',
            ],
            'help' => [
                'key' => 'Kleine letters, cijfers en underscores; dit is een vaste identificatie.',
                'group_key' => 'Onderdelen in dezelfde groep worden op de pagina onder één kop getoond.',
                'check_class' => 'Indien gekozen wordt de status elke minuut automatisch bepaald; zonder keuze geldt alleen de handmatige status.',
                'status_override' => 'Zolang ingesteld, wordt deze status getoond in plaats van het controleresultaat (bij onderhoud of een bekend incident).',
                'is_public' => 'Indien uitgeschakeld is het onderdeel alleen zichtbaar in het beheerpaneel.',
            ],
        ],
    ],
    'tracker_issues' => '{1} Op 1 van de afgelopen :days dagen is een storing geregistreerd.|[2,*] Op :count van de afgelopen :days dagen zijn storingen geregistreerd.',
];
