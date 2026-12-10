<?php

/*
| Installatiehandleiding voor beheerders: de pagina in het beheerpaneel, de uitvoer van `php artisan ops:guide` en de kopie in blueprints gebruiken deze teksten.
| Er staan geen geheime waarden in, alleen sleutelnamen, commando’s en stappen.
*/

return [
    'navigation' => 'Installatiehandleiding',
    'title' => 'Installatiehandleiding voor Beheerders',
    'description' => 'Omgevingssleutels, URL’s van providers, controlecommando’s, procesbeheer, back-ups, sleutelbeheer en de eindcontrolelijst voor een productie-installatie.',
    'page' => [
        'command_hint' => 'Dezelfde inhoud in de terminal: :command',
    ],
    'command' => [
        'invalid_locale' => 'Niet-ondersteunde taal: :locale',
        'invalid_format' => 'Niet-ondersteund formaat: :format (gebruik markdown of text)',
        'written' => 'Handleiding geschreven: :path',
        'unwritable' => 'Het handleidingsbestand kon niet worden geschreven: :path',
    ],

    'sections' => [
        'requirements' => ['title' => 'Vereisten', 'intro' => 'Wat er op de server klaar moet staan voordat u begint.'],
        'environment' => ['title' => 'Omgevingssleutels', 'intro' => 'Sleutels die u invult in het .env-bestand op de server. De waarden blijven uitsluitend op de server; deze handleiding bevat er geen.'],
        'webhooks' => ['title' => 'URL’s van Providers', 'intro' => 'Callback-URL’s die u registreert in de beheeromgevingen van de betaal-, e-mail- en sms-providers.'],
        'verification' => ['title' => 'Controlecommando’s', 'intro' => 'Voer ze na het invullen van de sleutels in volgorde uit; geen enkel commando toont een waarde.'],
        'processes' => ['title' => 'Processen, Planner en Webserver', 'intro' => 'Queue-workers, de planner en het realtimekanaal draaien onder Supervisor; de sjablonen staan in de map deploy van de repository.'],
        'backups' => ['title' => 'Back-ups', 'intro' => 'De nachtelijke back-up wordt door de planner gemaakt; de controle op terugzetten draait wekelijks.'],
        'keys' => ['title' => 'Sleutelbeheer', 'intro' => 'Aanmaken, bewaren en roteren van de applicatiesleutel, de licentiehandtekeningsleutels en de back-upversleutelingssleutel.'],
        'security' => ['title' => 'Beveiligingsheaders en Ontdekkingsbestanden', 'intro' => 'Beslissingen over het Content Security Policy, security.txt, ads.txt en het Android-verificatiebestand.'],
        'checklist' => ['title' => 'Controlelijst voor Livegang', 'intro' => 'Open de website pas voor het publiek wanneer elk punt is afgerond.'],
    ],

    'requirements' => [
        'extensions' => 'Vereiste PHP-extensies: :list.',
        'steps' => [
            'PHP 8.5, MySQL 8.4 (minimaal 8.0.16), Nginx met PHP-FPM, Supervisor, Node.js en Chromium (voor pdf-facturen) moeten zijn geïnstalleerd.',
            'Zorg voor één domeinnaam en een geldig HTTPS-certificaat; de applicatie draait vanuit releasemappen (releases, shared, current).',
            'Geen enkele geheime waarde wordt naar de repository, een pakket of deze handleiding geschreven; geheimen staan alleen in het .env-bestand op de server (rechten 0640).',
            'Kopieer bij de eerste installatie het sjabloon deploy/env.production.example naar .env en vul de onderstaande groepen in.',
        ],
    ],

    'env' => [
        'app' => ['title' => 'Applicatie', 'note' => 'Identiteit en adres. APP_KEY wordt eenmalig gegenereerd. TRUSTED_PROXIES is verplicht achter Nginx; een jokerteken dat elke proxy vertrouwt, wordt geweigerd. TRUSTED_HOST_ALIASES bevat de hostnamen (gescheiden door komma’s) die naast APP_URL en het siteadres worden geaccepteerd; subdomeinen worden niet automatisch vertrouwd.'],
        'database' => ['title' => 'Database', 'note' => 'Een MySQL-database en gebruiker die uitsluitend bij deze applicatie horen. De naam van een testdatabase wordt in productie geweigerd.'],
        'mail' => ['title' => 'E-mail (SMTP)', 'note' => 'Uitgaande e-mail. De log-driver wordt in productie geweigerd. De inloggegevens kunnen ook versleuteld in het paneel worden ingevoerd.'],
        'imap' => ['title' => 'Bouncepostbus (IMAP)', 'note' => 'De postbus die bounce- en klachtberichten leest. Als host en gebruiker leeg zijn, geldt de postbus als uitgeschakeld.'],
        'sms' => ['title' => 'Sms (NetGSM en Twilio)', 'note' => 'Turkse nummers gaan via NetGSM. SMS_INTERNATIONAL_DRIVER verzorgt nummers in het buitenland. In productie moet SMS_DRIVER op auto staan.'],
        'iyzico' => ['title' => 'iyzico', 'note' => 'Betalingen in Turkse lira. Zet IYZICO_BASE_URL bij livegang op het productieadres. IYZICO_SERVER_IP is het bij de provider geregistreerde uitgaande serveradres.'],
        'stripe' => ['title' => 'Stripe en Livemodus', 'note' => 'Betalingen in euro en dollar. Zet BILLING_LIVE_MODE pas aan nadat de productiesleutels zijn ingevuld; billing:check-config mislukt als sleuteltype en modus niet overeenkomen.'],
        'reverb' => ['title' => 'Realtimekanaal (Reverb)', 'note' => 'Paneelmeldingen en het live-overzicht. Browsers verbinden via Nginx met REVERB_HOST en REVERB_PORT; het Reverb-proces luistert lokaal op de REVERB_SERVER_*-waarden.'],
        'meilisearch' => ['title' => 'Zoeken (Meilisearch)', 'note' => 'In productie moet SCOUT_DRIVER op meilisearch staan. Bewaar de sleutel alleen op de server; voor ontwikkeling volstaat de databasedriver.'],
        'turnstile' => ['title' => 'Botcontrole (Turnstile)', 'note' => 'Wordt gebruikt in formulieren en afrekenpagina’s. De oorsprongen moeten aan het Content Security Policy worden toegevoegd (zie de groep CSP).'],
        'pdf' => ['title' => 'Pdf-generatie (Chromium)', 'note' => 'Pdf-facturen worden met Chromium gemaakt. Geef hier de paden op als de programma’s niet in het PATH staan. Containers zonder rootgebruiker hebben mogelijk LARAVEL_PDF_NO_SANDBOX nodig.'],
        'secrets' => ['title' => 'Back-up- en Licentiesleutels', 'note' => 'De back-upversleutelingssleutel en de map met de licentiehandtekeningsleutels. Alle staan buiten de releasemap en zijn alleen leesbaar voor de servicegebruiker.'],
        'csp' => ['title' => 'Content Security Policy', 'note' => 'Het paneel en de publieke website hebben aparte modi: enforce, report-only of off. Scheid extra oorsprongen met komma’s. De oorsprongen van een geconfigureerde Turnstile en van de actieve betaalprovider worden automatisch toegevoegd.'],
    ],

    'webhooks' => [
        'note' => 'De URL’s worden opgebouwd uit het basisadres van deze installatie. Handtekeningcontrole is op elk eindpunt verplicht; voer gedeelde geheimen identiek in bij de provider en in het .env-bestand.',
        'iyzico' => 'iyzico-betalingsmelding',
        'stripe' => 'Stripe-gebeurtenismelding (ondertekeningsgeheim STRIPE_WEBHOOK_SECRET)',
        'mailgun' => 'Mailgun-bezorg- en bounce-gebeurtenissen (COMMS_HOOK_MAILGUN_SIGNING_KEY)',
        'postmark' => 'Postmark-bezorg- en bounce-gebeurtenissen (COMMS_HOOK_POSTMARK_TOKEN)',
        'twilio' => 'Twilio-sms-bezorgrapport (NetGSM-rapporten haalt de planner op, een URL is niet nodig)',
        'support_inbound' => 'Inkomende supportpost: berichten die de mailprovider doorstuurt (het postbus-ID staat in het paneel)',
        'csp_report' => 'Overtredingsrapporten van browsers over het Content Security Policy (uw eigen server; niets te registreren)',
    ],

    'blocks' => [
        'verification' => 'Aanbevolen volgorde:',
        'processes' => 'Sjablonen in de repository (vul de plaatshouders in voor uw server):',
        'backups' => 'Commando’s:',
        'keys' => 'Commando’s:',
    ],
    'commands' => [
        'env_check' => 'Valideert het .env-bestand van productie (verplichte sleutels, rechten, poorten, extensies)',
        'billing_check' => 'Controleert de sleutels van de betaalproviders, de live- of testmodus, de voorwaarden- en privacypagina’s in alle vijf talen en de doorverwijzingsoorsprong',
        'health' => 'Voert de gezondheidscontroles uit voor database, queue, planner, schijf en meer',
        'license_keys' => 'Controleert of de licentiehandtekeningsleutels bestaan en ontsleuteld kunnen worden',
        'backup_verify' => 'Zet de nieuwste back-up terug in een lege controledatabase en controleert de aantallen',
        'lang_check' => 'Controleert of de vertaalbestanden van alle vijf de talen compleet en consistent zijn',
        'security_txt' => 'Vult het contact in security.txt vanuit het support-e-mailadres en publiceert het bestand (schrijft alleen lege velden)',
    ],
    'files' => [
        'supervisor' => 'Queue-workers (hoofd, bewaking, langdurige taken) en het Reverb-proces',
        'cron' => 'Planner: schedule:run elke minuut',
        'nginx' => 'Webserver: HTTPS, headers, statische bestanden, Reverb-proxy',
        'php_fpm' => 'PHP-FPM-pool',
        'php_ini' => 'PHP-instellingen voor productie',
        'env' => 'Sjabloon voor de productieomgeving',
        'deploy' => 'Deploy-script zonder downtime',
        'rollback' => 'Terugkeren naar de vorige release',
        'keys_setup' => 'Script dat de licentiehandtekeningsleutels in de blijvende map installeert',
    ],
    'backup_commands' => [
        'backup' => 'Maakt een database- en bestandsback-up (de planner voert dit elke nacht rond 02:10 uit)',
        'prune' => 'Toont oude back-ups volgens het bewaarbeleid (haal de optie weg om ze te verwijderen)',
        'verify' => 'Zet een back-up terug in de controledatabase en controleert die (wekelijks gepland)',
        'restore' => 'Zet een back-up terug in een doeldatabase; voor de live database zijn extra bevestigingsopties nodig',
    ],
    'key_commands' => [
        'generate' => 'Genereert een nieuw sleutelpaar voor licentiehandtekeningen',
        'status' => 'Toont actieve en uitgefaseerde sleutels',
        'rotate' => 'Schakelt over op een nieuwe sleutel; de oude blijft tijdens de overgang geldig',
        'retire' => 'Faseert de opgegeven sleutel uit',
        'reencrypt' => 'Versleutelt na een rotatie van APP_KEY alle versleutelde gegevens opnieuw (eerst als proefrun)',
    ],

    'processes_notes' => [
        'heading' => 'Opmerkingen over Processen',
        'steps' => [
            'De hoofdworker verwerkt de queues critical, messages, webhooks, default en low in die volgorde; bewaking en langdurige taken hebben eigen workers.',
            'De planner heeft maar één cronregel nodig; ops:health draait elke minuut en bewijst tegelijk dat de planner leeft.',
            'Herstart de workers na elke deploy; anders blijven ze de oude code uitvoeren.',
            'HSTS heeft één bron, namelijk Nginx; de HSTS-header die de applicatie verstuurt, wordt verborgen.',
        ],
    ],
    'backups_notes' => [
        'heading' => 'Opmerkingen over Back-ups',
        'steps' => [
            'BACKUP_ENCRYPTION_KEY is in productie verplicht en wordt ook op een aparte veilige plek bewaard; bij verlies zijn versleutelde back-ups niet meer te openen.',
            'BACKUP_DIRECTORY staat buiten de applicatiemap en is alleen bereikbaar voor de servicegebruiker.',
            'Vertrouw een back-up pas als de controle op terugzetten is geslaagd; volg het resultaat in het paneel op de pagina Systeemstatus.',
        ],
    ],
    'keys_notes' => [
        'heading' => 'Opmerkingen over Sleutels',
        'steps' => [
            'Voeg bij het roteren van APP_KEY de oude waarde toe aan APP_PREVIOUS_KEYS, zodat versleutelde gegevens leesbaar blijven. Verwijder haar pas nadat licensing:keys:reencrypt foutloos is afgerond.',
            'De privésleutels voor licentiehandtekeningen staan in een blijvende map buiten de releasemap (deploy/scripts/keys-setup.sh). Geef de publieke sleutel alleen tijdens het releaseproces door aan de productzijde.',
            'Zet sleutels nooit in de repository, in chattools of in e-mail; roteer elke sleutel waarvan u een lek vermoedt direct.',
            'Geheimen van betaal-, sms- en e-mailproviders staan alleen in het .env-bestand op de server; houd hun rechten in de providerdashboards zo smal mogelijk.',
        ],
    ],

    'security_headers' => [
        'heading' => 'Content Security Policy (CSP)',
        'steps' => [
            'CSP_PANEL_MODE voor het paneel en CSP_PUBLIC_MODE voor de publieke website staan standaard op enforce.',
            'Publieke pagina’s worden gecachet, dus hun inline stijlen worden via een hash toegestaan; pagina’s die niet gecachet worden (support, status, offlinepagina) gebruiken per verzoek een nonce.',
            'Het paneel heeft vanwege Filament en Alpine inline scripts en stijlen nodig; de beperkingen voor object, base, form en frame blijven gelden.',
            'Vul bij een nieuwe externe oorsprong (Turnstile, betaalprovider) de bijbehorende CSP_EXTRA_*-sleutel in; overtredingen verschijnen in het beveiligingslogboek als csp_violation en worden verzameld op /csp-report.',
        ],
    ],
    'discovery_files' => [
        'heading' => 'Ontdekkingsbestanden',
        'steps' => [
            'security.txt: php artisan ops:security-txt:enable vult het contact vanuit het support-e-mailadres in de Algemene Instellingen, zet de vervaldatum binnen een jaar en activeert het bestand. Bewerk het later op de SEO-pagina onder Instellingen; beheerders krijgen vóór de vervaldatum een melding.',
            'ads.txt en app-ads.txt staan bewust uit: deze website toont geen advertenties en autoriseert geen advertentieverkopers. De eindpunten geven 404 in plaats van een leeg bestand te publiceren; activeer ze op de SEO-pagina zodra er geadverteerd wordt.',
            'assetlinks.json: voer de pakketnaam en de handtekeningvingerafdruk van de Android-app (TWA) in bij de PWA-instellingen; het eindpunt geeft alleen inhoud terug als beide zijn ingevuld. Haal de vingerafdruk uit de Play Console, op de pagina voor appondertekening.',
        ],
    ],

    'checklist' => [
        'heading' => 'Controlelijst',
        'steps' => [
            'ops:env:check --extensions --strict meldt geen fouten en geen waarschuwingen.',
            'billing:check-config is schoon; met iyzico en Stripe zijn een echte kaartbetaling en een terugbetaling geprobeerd.',
            'De callback-URL’s van de providers zijn geregistreerd en van elk verschijnt een testgebeurtenis in de lijst Betalingsgebeurtenissen.',
            'Er is een test-e-mail via SMTP en een test-sms via NetGSM verstuurd, en de IMAP-postbus heeft een bouncebericht verwerkt.',
            'Reverb draait en een paneelmelding komt direct binnen. De Meilisearch-indexen zijn opgebouwd en zoeken levert resultaten.',
            'Een pdf-factuur kan met Chromium worden gemaakt.',
            'Supervisor-workers en cron draaien; de pagina Systeemstatus is groen.',
            'De nachtelijke back-up is gemaakt en de controle op terugzetten is geslaagd; de versleutelingssleutel is apart bewaard.',
            'De licentiehandtekeningsleutels zijn geïnstalleerd in de blijvende map (licensing:keys:check).',
            'Het beveiligingslogboek bevat geen nieuwe csp_violation-regels; alle publieke pagina’s openen zonder CSP-fouten in de browserconsole.',
            'security.txt is actief en geldig; robots.txt, de sitemap en het manifest tonen het juiste domein.',
            'Nadat het eerste beheerdersaccount bestaat, zijn de regels ADMIN_EMAIL en ADMIN_PASSWORD uit het .env-bestand verwijderd.',
            'De toestemmingsbanner legt alleen de keuze van de bezoeker vast; op dit moment is geen enkel script daarvan afhankelijk. Wordt er een trackingscript aan de site toegevoegd, dan moet de toestemmingscontrole in dat script worden ingebouwd.',
            'De voorwaarden- en privacypagina’s zijn in elke taal gepubliceerd (de toestemming bij het afrekenen verwijst ernaar) en de doorverwijzing naar de betaalprovider werkt in de browser zonder CSP-overtreding.',
        ],
    ],
];
