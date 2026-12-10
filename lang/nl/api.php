<?php

/*
| Genel API, webhook ve geliştirici paneli metinleri (API hata gövdeleri dahil).
*/

return [
    'scopes' => [
        'api:access' => 'API-toegang (vereiste basisscope)',
        'customers:read' => 'Klanten lezen',
        'licenses:read' => 'Licenties lezen',
        'tickets:read' => 'Supporttickets lezen',
        'tickets:reply' => 'Supporttickets beantwoorden',
        'payments:read' => 'Betalingen lezen',
    ],
    'actions' => [
        'copy' => 'Kopiëren',
        'close' => 'Sluiten',
    ],
    'tags' => [
        'meta' => 'Servicestatus en tokengegevens',
        'customers' => 'Klantgegevens',
        'licenses' => 'Licentiegegevens (licentiesleutels worden nooit getoond)',
        'tickets' => 'Supporttickets en antwoorden',
        'payments' => 'Betalingsgegevens',
    ],
    'openapi' => [
        'description' => 'Openbare REST-API van het beheerpaneel. Authenticatie verloopt met een persoonlijk toegangstoken dat als Bearer-token wordt verzonden.',
        'security' => 'Persoonlijk toegangstoken dat in het beheerpaneel is aangemaakt. De effectieve machtiging is de doorsnede van de tokenscope en de actuele rolmachtigingen van de eigenaar.',
        'ok' => 'Geslaagd antwoord.',
        'unauthenticated' => 'Token ontbreekt, is ongeldig, verlopen of ingetrokken.',
        'forbidden' => 'Het token mist de vereiste scope of het verzoek is niet toegestaan.',
        'validation_failed' => 'Het verzoek is niet door de validatie gekomen.',
        'rate_limited' => 'Te veel verzoeken. Probeer het opnieuw na de tijd die in de header Retry-After staat.',
    ],
    'problems' => [
        'validation_failed' => [
            'title' => 'Validatie mislukt',
            'detail' => 'Het verzoek bevat ongeldige gegevens.',
        ],
        'forbidden' => [
            'title' => 'Verboden',
            'detail' => 'U mag deze actie niet uitvoeren.',
        ],
        'not_found' => [
            'title' => 'Niet gevonden',
            'detail' => 'De gevraagde bron bestaat niet.',
        ],
        'rate_limited' => [
            'title' => 'Te veel verzoeken',
            'detail' => 'De verzoeklimiet is overschreden. Probeer het later opnieuw.',
        ],
        'unauthenticated' => [
            'title' => 'Niet geauthenticeerd',
            'detail' => 'Een geldig toegangstoken is vereist.',
        ],
        'method_not_allowed' => [
            'title' => 'Methode niet toegestaan',
            'detail' => 'Deze HTTP-methode wordt door dit eindpunt niet ondersteund.',
        ],
        'server_error' => [
            'title' => 'Serverfout',
            'detail' => 'Het verzoek kon niet worden verwerkt. Vermeld het verzoek-ID wanneer u contact opneemt met support.',
        ],
        'bad_request' => [
            'title' => 'Ongeldig verzoek',
            'detail' => 'Het verzoek kon niet worden begrepen.',
        ],
        'api_disabled' => [
            'title' => 'API uitgeschakeld',
            'detail' => 'De API is momenteel uitgeschakeld.',
        ],
        'ip_not_allowed' => [
            'title' => 'IP-adres niet toegestaan',
            'detail' => 'Dit token kan niet vanaf uw IP-adres worden gebruikt.',
        ],
        'insufficient_scope' => [
            'title' => 'Onvoldoende scope',
            'detail' => 'Het token heeft niet de scope die voor dit eindpunt vereist is.',
            'detail_with_scope' => 'Het token heeft de vereiste scope niet: :scope.',
        ],
        'idempotency_key_invalid' => [
            'title' => 'Ongeldige idempotentiesleutel',
            'detail' => 'De header Idempotency-Key moet uit 1 tot 255 afdrukbare ASCII-tekens bestaan.',
        ],
        'idempotency_in_progress' => [
            'title' => 'Verzoek wordt verwerkt',
            'detail' => 'Een verzoek met deze idempotentiesleutel wordt nog verwerkt.',
        ],
        'idempotency_key_reused' => [
            'title' => 'Idempotentiesleutel opnieuw gebruikt',
            'detail' => 'Deze idempotentiesleutel is al met een ander verzoek gebruikt.',
        ],
        'ticket_not_writable' => [
            'title' => 'Ticket niet beschrijfbaar',
            'detail' => 'Het ticket kan in de huidige status dit antwoord niet ontvangen.',
        ],
    ],
    'tokens' => [
        'model' => 'API-token',
        'plural' => 'API-tokens',
        'never_used' => 'Nooit gebruikt',
        'fields' => [
            'name' => 'Naam',
            'description' => 'Beschrijving',
            'owner' => 'Eigenaar',
            'days' => 'Geldigheidsduur (dagen)',
            'days_help' => 'Tussen 1 en :max dagen.',
            'scopes' => 'Token-scopes',
            'scopes_help' => 'Alleen scopes die de rol van de eigenaar toestaat, worden getoond.',
            'ip_allowlist' => 'Toegestane IP-adressen',
            'ip_allowlist_help' => 'Optioneel. IP-adressen of CIDR-bereiken; laat leeg voor geen beperking.',
            'ip_allowlist_required' => 'Verplicht. IP-adressen of CIDR-bereiken.',
            'ip_invalid' => 'Voer een geldig IP-adres of CIDR-bereik in.',
            'expires_at' => 'Verloopt',
            'last_used' => 'Laatst gebruikt',
            'status' => 'Status',
        ],
        'status' => [
            'active' => 'Actief',
            'revoked' => 'Ingetrokken',
            'expired' => 'Verlopen',
        ],
        'actions' => [
            'create' => 'API-token aanmaken',
            'usage' => 'Gebruik',
            'renew' => 'Vernieuwen',
            'revoke' => 'Intrekken',
        ],
        'created' => [
            'title' => 'Token aangemaakt',
            'body' => 'Kopieer dit token nu. Het wordt slechts één keer getoond en kan later niet meer worden opgevraagd.',
        ],
        'renew' => [
            'heading' => 'Token vernieuwen',
            'description' => 'Er wordt een nieuw token met dezelfde instellingen aangemaakt. Het oude token werkt na :hours uur niet meer.',
        ],
        'revoke' => [
            'heading' => 'Token intrekken',
            'description' => 'Het token werkt direct niet meer. Dit kan niet ongedaan worden gemaakt.',
            'done' => 'Token ingetrokken.',
        ],
        'usage' => [
            'heading' => 'Gebruik van “:name”',
            'summary' => 'Afgelopen 30 dagen: :requests verzoeken, :errors fouten, :limited afgeremd door de limiet.',
        ],
        'errors' => [
            'lifetime' => 'De geldigheidsduur moet tussen 1 en :max dagen liggen.',
            'allowlist_required' => 'Voor nieuwe tokens is een IP-toelatingslijst vereist.',
            'owner_missing' => 'De eigenaar van het token bestaat niet meer.',
            'not_renewable' => 'Alleen een actief token kan worden vernieuwd; maak voor een ingetrokken of verlopen token een nieuw token aan.',
            'unknown_scope' => 'Onbekende scope: :scope.',
            'scope_not_granted' => 'De eigenaar van het token mag deze scope niet gebruiken: :scope.',
        ],
    ],
    'webhooks' => [
        'model' => 'Webhook-eindpunt',
        'plural' => 'Webhook-eindpunten',
        'test_queued' => 'Testgebeurtenis in de wachtrij geplaatst.',
        'fields' => [
            'name' => 'Naam',
            'url' => 'URL',
            'url_help' => 'Moet een openbaar HTTPS-adres zijn. Privé- en interne adressen worden geblokkeerd.',
            'description' => 'Beschrijving',
            'events' => 'Gebeurtenissen',
            'events_count' => 'Gebeurtenissen',
            'status' => 'Status',
            'last_success' => 'Laatste succes',
            'last_failure' => 'Laatste fout',
            'consecutive_failures' => 'Opeenvolgende fouten',
        ],
        'status' => [
            'active' => 'Actief',
            'disabled' => 'Uitgeschakeld',
            'auto_disabled' => 'Automatisch uitgeschakeld',
        ],
        'actions' => [
            'create' => 'Webhook-eindpunt aanmaken',
            'test' => 'Testgebeurtenis verzenden',
            'enable' => 'Inschakelen',
            'disable' => 'Uitschakelen',
            'rotate' => 'Geheime sleutel vernieuwen',
        ],
        'rotate' => [
            'heading' => 'Geheime sleutel vernieuwen',
            'description' => 'Er wordt een nieuwe geheime sleutel gegenereerd. De oude sleutel blijft nog :hours uur geldig, zodat ontvangers zonder onderbreking kunnen overstappen.',
        ],
        'secret' => [
            'title' => 'Ondertekeningssleutel',
            'body' => 'Kopieer deze geheime sleutel nu. Hij wordt slechts één keer getoond en kan later niet meer worden opgevraagd.',
        ],
        'errors' => [
            'limit' => 'Het maximum van :max webhook-eindpunten is bereikt.',
            'payload_expired' => 'De inhoud van deze bezorging is verlopen en kan niet meer opnieuw worden verzonden.',
        ],
        'url_errors' => [
            'malformed' => 'De URL is ongeldig opgebouwd.',
            'userinfo' => 'De URL mag geen inloggegevens bevatten.',
            'scheme' => 'De URL moet HTTPS gebruiken.',
            'port' => 'Deze poort is niet toegestaan.',
            'unresolvable' => 'De hostnaam kon niet worden omgezet.',
            'private_address' => 'De URL verwijst naar een privé- of intern adres.',
        ],
        'events' => [
            'license' => [
                'issued' => 'Licentie uitgegeven',
                'activated' => 'Licentie geactiveerd',
                'expiring' => 'Licentie verloopt binnenkort',
                'expired' => 'Licentie verlopen',
                'suspended' => 'Licentie opgeschort',
                'revoked' => 'Licentie ingetrokken',
                'module_granted' => 'Licentiemodule toegekend',
            ],
            'release' => [
                'published' => 'Versie gepubliceerd',
            ],
            'payment' => [
                'succeeded' => 'Betaling geslaagd',
                'failed' => 'Betaling mislukt',
                'refunded' => 'Betaling terugbetaald',
            ],
            'subscription' => [
                'renewed' => 'Abonnement verlengd',
                'renewal_failed' => 'Abonnementsverlenging mislukt',
                'cancelled' => 'Abonnement opgezegd',
            ],
            'billing' => [
                'invoice_issued' => 'Factuur uitgegeven',
                'invoice_overdue' => 'Factuur achterstallig',
            ],
            'support' => [
                'ticket_created' => 'Supportticket aangemaakt',
                'ticket_replied_customer' => 'Klant heeft op ticket gereageerd',
            ],
            'webhook' => [
                'test' => 'Testgebeurtenis',
            ],
        ],
    ],
    'deliveries' => [
        'model' => 'Webhook-bezorging',
        'plural' => 'Webhook-bezorgingen',
        'fields' => [
            'created_at' => 'Tijd',
            'endpoint' => 'Eindpunt',
            'event' => 'Gebeurtenis',
            'attempt' => 'Poging',
            'status' => 'Status',
            'response_status' => 'HTTP-status',
            'duration' => 'Duur',
        ],
        'status' => [
            'pending' => 'In afwachting',
            'retrying' => 'Wordt opnieuw geprobeerd',
            'succeeded' => 'Geslaagd',
            'failed' => 'Mislukt',
            'abandoned' => 'Opgegeven',
        ],
        'actions' => [
            'response' => 'Antwoord bekijken',
            'replay' => 'Opnieuw verzenden',
        ],
        'response' => [
            'heading' => 'Antwoord van de ontvanger',
            'empty' => 'Er is geen antwoord ontvangen.',
        ],
        'replay' => [
            'heading' => 'Bezorging opnieuw verzenden',
            'description' => 'De bezorging wordt met hetzelfde gebeurtenis-ID opnieuw verzonden als nieuw bezorgingsrecord.',
            'done' => 'Bezorging in de wachtrij geplaatst voor opnieuw verzenden.',
        ],
    ],
    'overview' => [
        'navigation' => 'API-overzicht',
        'title' => 'API-overzicht',
        'download' => 'OpenAPI-document downloaden',
        'columns' => [
            'scope' => 'Bereik (scope)',
            'description' => 'Beschrijving',
            'method' => 'Methode',
            'path' => 'Pad',
            'required_scope' => 'Vereiste scope',
            'summary' => 'Samenvatting',
        ],
        'sections' => [
            'base' => 'Basisadres',
            'scopes' => 'Token-scopes',
            'endpoints' => 'Eindpunten',
        ],
    ],
    'console' => [
        'openapi_written' => 'OpenAPI-document geschreven: :path',
        'prune_done' => ':logs API-logregels opgeschoond en :payloads webhook-inhoud gewist.',
        'recover_done' => ':count bezorging is opnieuw in de wachtrij gezet.|:count bezorgingen zijn opnieuw in de wachtrij gezet.',
    ],

    'settings' => [
        'navigation' => 'API-instellingen',
        'title' => 'API-instellingen',
        'intro' => 'Een leeg veld gebruikt de omgevingswaarde (.env); een ingevuld veld overschrijft die. Beveiligingssleutels en SSRF-regels zijn niet via het paneel te wijzigen.',
        'environment_default' => 'Omgevingsstandaard',
        'on' => 'Aan',
        'off' => 'Uit',
        'sections' => [
            'access' => 'Toegang en limieten',
            'webhooks' => 'Uitgaande webhooks',
        ],
        'fields' => [
            'enabled' => 'API-status',
            'require_ip_allowlist' => 'IP-toelatingslijst verplicht',
            'token_default_days' => 'Standaard geldigheidsduur token (dagen)',
            'token_max_days' => 'Maximale geldigheidsduur token (dagen)',
            'rate_limit_per_minute' => 'Verzoeken per minuut (per token)',
            'webhooks_enabled' => 'Webhookstatus',
            'webhooks_max_endpoints' => 'Maximaal aantal webhook-eindpunten',
        ],
    ],
];
