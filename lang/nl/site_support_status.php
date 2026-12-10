<?php

/*
| Interfaceteksten van het openbare supportportaal (/support) en de openbare statuspagina (/status).
| Veldnamen en validatiekenmerken staan in `support_portal`, de status-, incident- en e-mailtermen in `monitoring_status`.
*/

return [
    'support' => [
        'script_wait' => 'Het formulier wordt voorbereid. Blijft de knop uitgeschakeld, controleer dan uw verbinding en laad de pagina opnieuw; uw invoer blijft op deze pagina staan.',
        'request_error' => [
            'network' => 'Het verzoek kon niet worden verzonden. Controleer uw verbinding en probeer het opnieuw; uw invoer blijft staan.',
            'offline' => 'U bent offline. Probeer het opnieuw zodra de verbinding terug is; uw invoer blijft staan.',
            'expired' => 'Deze pagina is verlopen. Laad haar opnieuw om verder te gaan.',
            'throttled' => 'Te veel pogingen in korte tijd. Wacht even en probeer het opnieuw.',
            'server' => 'De actie kon niet worden voltooid. Probeer het straks opnieuw; uw invoer blijft staan.',
            'retry' => 'Opnieuw proberen',
            'reload' => 'Pagina herladen',
        ],
        'home' => [
            'title' => 'Supportcentrum',
            'description' => 'Stuur ons hier uw vraag of verzoek. Terwijl u het onderwerp typt, geven voorgestelde helpartikelen vaak meteen een antwoord.',
            'form' => [
                'title' => 'Supportverzoek indienen',
                'description' => 'Hoe uitgebreider uw beschrijving, hoe sneller wij kunnen antwoorden.',
                'optional' => 'Optionele gegevens',
                'help' => [
                    'subject' => 'Vat uw probleem kort samen.',
                    'body' => 'Beschrijf wat u wilde doen, wat er gebeurde en welke foutmelding verscheen.',
                    'domain' => 'Het domein waarop het probleem optreedt, bijvoorbeeld example.com.',
                    'license_key' => 'Na verificatie koppelen wij uw verzoek aan uw licentie; anders wordt de sleutel genegeerd.',
                    'attachments' => 'Maximaal :count bestanden. Bestanden die de beveiligingscontrole niet doorstaan, worden niet geaccepteerd.',
                ],
                'consent' => 'Ik ga ermee akkoord dat mijn persoonsgegevens worden verwerkt om mijn verzoek te beantwoorden.',
                'submit' => 'Verzoek verzenden',
                'noscript' => 'Voor de botcontrole is JavaScript nodig. Schakel JavaScript in om het formulier te verzenden, of stuur uw verzoek per e-mail.',
            ],
            'suggestions' => [
                'title' => 'Bekijk dit eerst',
                'description' => 'Deze artikelen over uw onderwerp lossen het probleem mogelijk op.',
                'dismiss' => 'Niet nuttig',
            ],
            'aside_label' => 'Hulp en contact',
            'lookup' => [
                'title' => 'Mijn verzoeken zoeken',
                'description' => 'Voer uw e-mailadres in; wij sturen u een link naar uw recente verzoeken.',
                'submit' => 'Link verzenden',
                'sent' => 'Als er voor dit adres een verzoek bestaat, hebben wij een link verzonden die :hours uur geldig is. Controleer uw inbox en spammap.',
                'noscript' => 'Voor de botcontrole is JavaScript nodig. Schakel JavaScript in om een link aan te vragen.',
            ],
            'status' => [
                'title' => 'Systeemstatus',
                'description' => 'Bekijk de actuele status van onze diensten en onderhoudsaankondigingen.',
                'open' => 'Statuspagina openen',
            ],
            'contact' => [
                'title' => 'Andere manieren',
                'description' => 'U kunt ons ook rechtstreeks bereiken.',
            ],
        ],
        'received' => [
            'title' => 'Verzoek ontvangen',
            'description' => 'Uw verzoek is bij het supportteam binnengekomen. Binnenkort volgt een e-mail met uw verzoeknummer en volglink.',
            'reference' => 'Uw verzoeknummer',
            'next' => [
                'title' => 'Hoe het verdergaat',
                'steps' => [
                    'confirm' => [
                        'title' => 'Bevestigingsmail',
                        'description' => 'U ontvangt een e-mail met uw verzoeknummer en volglink.',
                    ],
                    'review' => [
                        'title' => 'Beoordeling door het team',
                        'description' => 'Ons supportteam beoordeelt uw verzoek en vraagt zo nodig om meer gegevens.',
                    ],
                    'reply' => [
                        'title' => 'Antwoord',
                        'description' => 'Antwoorden komen per e-mail binnen; via dezelfde link kunt u het gesprek voortzetten.',
                    ],
                ],
            ],
            'rejected' => [
                'title' => 'Sommige bijlagen zijn niet toegevoegd',
                'description' => 'Deze bestanden zijn niet aan uw verzoek toegevoegd, omdat ze de beveiligingscontrole niet doorstonden.',
            ],
            'back' => 'Terug naar het supportcentrum',
        ],
        'tickets' => [
            'title' => 'Mijn verzoeken',
            'description' => 'Verzoeken van de afgelopen :days dagen. Kies een verzoek voor details en het gesprek.',
            'columns' => [
                'number' => 'Nr.',
                'subject' => 'Onderwerp',
                'status' => 'Voortgang',
                'updated' => 'Laatste wijziging',
            ],
            'new' => 'Nieuw verzoek indienen',
            'empty' => [
                'title' => 'Geen verzoeken gevonden',
                'description' => 'Er zijn geen recente verzoeken voor dit adres.',
            ],
        ],
        'ticket' => [
            'page_title' => 'Verzoek :number',
            'details' => 'Gegevens van het verzoek',
            'fields' => [
                'number' => 'Verzoeknummer',
                'status' => 'Voortgang',
                'type' => 'Soort',
                'opened' => 'Aangemaakt',
                'updated' => 'Laatste activiteit',
            ],
            'conversation' => [
                'title' => 'Gesprek',
                'you' => 'U',
                'redacted' => 'Dit bericht is om privacyredenen verwijderd.',
                'empty' => 'Dit verzoek bevat nog geen berichten om te tonen.',
            ],
            'reply' => [
                'title' => 'Antwoord schrijven',
                'help' => 'Uw antwoord wordt per e-mail aan het supportteam doorgegeven.',
                'submit' => 'Antwoord verzenden',
                'sent' => 'Uw antwoord is verzonden. Wij komen zo snel mogelijk bij u terug.',
                'resolve' => 'Mijn probleem is opgelost',
                'resolve_help' => 'Is uw probleem verholpen, dan kunt u het verzoek als opgelost markeren.',
            ],
            'status' => [
                'new' => 'Ontvangen',
                'open' => 'In behandeling',
                'pending' => 'Wacht op uw antwoord',
                'on_hold' => 'In de wacht',
                'resolved' => 'Opgelost',
                'closed' => 'Gesloten',
                'merged' => 'Gesloten',
            ],
        ],
        'csat' => [
            'title' => 'Tevredenheidsonderzoek',
            'description' => 'Uw ervaring helpt ons onze dienstverlening te verbeteren.',
            'ticket' => 'Verzoek :number',
            'question' => 'Hoe tevreden bent u over de afhandeling van uw verzoek?',
            'scale' => [
                'low' => 'Helemaal niet tevreden',
                'high' => 'Zeer tevreden',
            ],
            'comment' => 'Uw opmerking',
            'comment_help' => 'Maximaal :max tekens.',
            'choose_rating' => 'Kies een beoordeling.',
            'submit' => 'Beoordeling verzenden',
            'thanks' => [
                'title' => 'Hartelijk dank',
                'description' => 'Uw feedback is opgeslagen.',
                'badge' => 'Bedankt',
            ],
            'invalid' => [
                'title' => 'Link ongeldig',
                'description' => 'Deze onderzoekslink is ongeldig of verlopen.',
                'badge' => 'Ongeldige link',
            ],
        ],
        'denied' => [
            'title' => 'Deze link kan niet worden geopend',
            'description' => 'De link is mogelijk ongeldig, verlopen of ingetrokken. Hieronder kunt u met uw e-mailadres een nieuwe link aanvragen.',
        ],
    ],

    'status' => [
        'overall' => [
            'operational' => 'Alle systemen werken naar behoren.',
            'degraded' => 'Bij sommige diensten zijn de prestaties verminderd.',
            'partial_outage' => 'Bij sommige diensten is sprake van een storing.',
            'major_outage' => 'Bij de diensten is sprake van een grote storing.',
            'maintenance' => 'Gepland onderhoud is bezig.',
        ],
        'updated' => 'Laatst bijgewerkt: :time',
        'strip' => [
            'label' => 'Samenvatting van de componentstatus',
        ],
        'components' => [
            'title' => 'Diensten',
            'uptime' => ':percent beschikbaarheid',
            'no_data' => 'Nog geen metingen',
        ],
        'bars' => [
            'summary' => 'Dagelijkse status van de afgelopen :days dagen',
            'older' => ':days dagen geleden',
            'today' => 'Vandaag',
            'no_data' => 'Geen gegevens',
            'details' => 'Dagdetails',
            'columns' => [
                'day' => 'Dag',
                'status' => 'Toestand',
                'downtime' => 'Uitvaltijd',
            ],
            'minutes' => ':count min.',
            'clear' => 'In de afgelopen :days dagen is geen uitval geregistreerd.',
        ],
        'incidents' => [
            'active' => [
                'title' => 'Lopende incidenten',
                'none' => 'Er zijn momenteel geen lopende incidenten.',
            ],
            'recent' => [
                'title' => 'Eerdere incidenten',
                'none' => 'In de afgelopen :days dagen is geen incident opgelost.',
            ],
            'started' => 'Begin',
            'resolved' => 'Opgelost',
            'impact' => 'Gevolgen',
            'updates' => 'Updates',
            'no_updates' => 'Voor dit incident is nog geen update gepubliceerd.',
            'back' => 'Terug naar de statuspagina',
        ],
        'maintenance' => [
            'title' => 'Onderhoudsaankondigingen',
            'active' => 'Onderhoud bezig',
            'upcoming' => 'Gepland onderhoud',
        ],
        'subscribe' => [
            'title' => 'Updates ontvangen',
            'description' => 'Ontvang aankondigingen over incidenten en onderhoud per e-mail. Het abonnement begint met de bevestigingslink in de e-mail.',
            'email' => 'E-mailadres',
            'submit' => 'Abonneren',
            'trap' => 'Laat dit veld leeg',
            'feeds' => 'Feeds',
        ],
        'subscription' => [
            'received' => [
                'title' => 'Controleer uw e-mail',
                'description' => 'Als het adres geldig is, hebben wij een bevestigingslink verzonden. Het abonnement begint zodra u de link opent.',
            ],
            'confirm' => [
                'title' => 'Abonnement bevestigen',
                'description' => 'Gebruik de knop hieronder om statusmeldingen te ontvangen.',
            ],
            'confirmed' => [
                'title' => 'Abonnement bevestigd',
                'description' => 'Wij sturen aankondigingen over incidenten en onderhoud naar dit adres.',
            ],
            'unavailable' => [
                'title' => 'Bevestiging niet voltooid',
                'description' => 'Dit abonnement kan niet worden bevestigd; mogelijk is het al opgezegd. Op de statuspagina kunt u zich opnieuw abonneren.',
            ],
            'unsubscribe' => [
                'title' => 'Abonnement opzeggen',
                'description' => 'Gebruik de knop hieronder om geen statusmeldingen meer naar dit adres te ontvangen.',
            ],
            'unsubscribed' => [
                'title' => 'Abonnement opgezegd',
                'description' => 'Wij sturen geen statusmeldingen meer naar dit adres. Bedenkt u zich, dan kunt u zich op de statuspagina opnieuw abonneren.',
            ],
            'error' => [
                'title' => 'Abonnement niet opgeslagen',
                'description' => 'Voer een geldig e-mailadres in en probeer het opnieuw.',
            ],
            'back' => 'Terug naar de statuspagina',
        ],
    ],
];
