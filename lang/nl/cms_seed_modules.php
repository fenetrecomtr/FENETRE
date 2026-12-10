<?php

/*
| Startinhoud van de modulepagina’s: de paginatekst voor elke module in de catalogus. Prijzen en omvang komen uit de catalogus;
| hier staat alleen de beschrijving. `CmsModuleProfileSeeder` schrijft ze bij de eerste installatie, daarna wordt ze in het paneel beheerd.
*/

return [
    'cta' => [
        'title' => 'Past deze module bij uw bedrijf?',
        'text' => 'Beschrijf hoe u werkt, dan bekijken we samen hoe de module in uw werkwijze past.',
        'primary' => 'Contact opnemen',
        'secondary' => 'Prijzen bekijken',
    ],

    'modules' => [
        'production' => [
            'slug' => 'productie',
            'headline' => 'Productie',
            'tagline' => 'De hele werkvloer, van werkorder tot kwaliteitscontrole.',
            'summary' => 'Werkorders, stuklijsten, werkstations, capaciteitsplanning en kwaliteitscontrole. Productiebeheer gekoppeld aan voorraad.',
            'seo_title' => 'Productiemodule: werkorders, stuklijsten, capaciteit',
            'body' => '<p>De productiemodule beheert de gang van zaken op de werkvloer, van verkooporder tot eindproduct, op dezelfde gegevens als de voorraad. Welke klus op welk werkstation, met welk materiaal en in welke volgorde wordt uitgevoerd, ziet u in één planning.</p><h2>Wat u kunt doen</h2><ul><li>Stuklijsten vastleggen en de materiaalbehoefte automatisch berekenen</li><li>Werkorders plannen op werkstation en capaciteit</li><li>Productie en kwaliteitsresultaten vastleggen op de werkstationschermen</li></ul><p>De module bouwt voort op het voorraadbeheer in het basispakket; verbruikt materiaal en geproduceerde goederen worden als voorraadmutaties geboekt.</p>',
            'features' => [
                ['title' => 'Werkorders', 'text' => 'Maak werkorders aan uit verkooporders en volg status en verantwoordelijke.'],
                ['title' => 'Stuklijsten', 'text' => 'Bereken de materiaalbehoefte uit de stuklijst en zie tekorten vooraf.'],
                ['title' => 'Werkstations en capaciteit', 'text' => 'Verdeel de werkdruk met een planning per werkstation en een capaciteitsbord.'],
                ['title' => 'Kwaliteitscontrole', 'text' => 'Leg kwaliteitsresultaten per productiestap vast en volg afwijkingen op.'],
            ],
        ],
        'service_field' => [
            'slug' => 'service-en-buitendienst',
            'headline' => 'Service en buitendienst',
            'tagline' => 'Van serviceverzoek tot montage: al het werk in het veld op één plek.',
            'summary' => 'Serviceverzoeken, garantiebewaking, buitendienstbezoeken, montagegegevens, reserveonderdelen en een kennisbank.',
            'seo_title' => 'Servicemodule: verzoeken, garantie, montage',
            'body' => '<p>De module Service en buitendienst brengt een klantverzoek naar het team in het veld en vandaar naar de factuur. Garantiestatus, gebruikte onderdelen en uitgevoerd werk staan in hetzelfde dossier.</p><h2>Wat u kunt doen</h2><ul><li>Serviceverzoeken beheren per verantwoordelijke en oplostijd</li><li>Bezoeken en montageopdrachten aan de buitendienst toewijzen</li><li>Garantiegegevens en gebruik van reserveonderdelen bijhouden</li></ul><p>Het buitendienstteam volgt zijn taken in het eigen portaal en op de telefoon. De module gebruikt voorraad- en personeelsgegevens.</p>',
            'features' => [
                ['title' => 'Serviceverzoeken', 'text' => 'Verzamel verzoeken in een wachtrij, wijs ze toe en volg de oplostijd.'],
                ['title' => 'Garantiebewaking', 'text' => 'De garantiestatus van een product verschijnt automatisch in het servicedossier.'],
                ['title' => 'Bezoeken en montage', 'text' => 'Wijs bezoeken en montageopdrachten toe aan het team en leg het resultaat ter plaatse vast.'],
                ['title' => 'Onderdelen en kennisbank', 'text' => 'Boek gebruikte onderdelen van de voorraad af en bewaar oplossingen in een gedeelde kennisbank.'],
            ],
        ],
        'hr' => [
            'slug' => 'personeelszaken',
            'headline' => 'Personeelszaken',
            'tagline' => 'Alle personeelsprocessen, van verlof tot loonadministratie.',
            'summary' => 'Verlof en overuren, urenregistratie en roosters, loonadministratie, onkosten, beoordeling, werving en documentbeheer.',
            'seo_title' => 'HR-module: verlof, uren en loonadministratie',
            'body' => '<p>De HR-module voegt werktijdregelingen en beloningsprocessen toe aan het personeelsregister in het basispakket. Verlof, overuren en onkosten van een medewerker komen samen op dezelfde personeelskaart.</p><h2>Wat u kunt doen</h2><ul><li>Verlof- en overurenaanvragen beheren met een goedkeuringsstroom</li><li>Urenregistratie en roosters voorbereiden</li><li>Loonadministratie en onkostenprocessen vastleggen</li></ul><p>Werving, beoordelingen en personeelsdocumenten maken ook deel uit van de module.</p>',
            'features' => [
                ['title' => 'Verlof en overuren', 'text' => 'Laat aanvragen een goedkeuringsstroom doorlopen en volg saldi automatisch.'],
                ['title' => 'Uren en roosters', 'text' => 'Beheer werktijden en roosters vanaf één plek.'],
                ['title' => 'Loon en onkosten', 'text' => 'Voer loonberekeningen en personeelsonkosten uit in vastgelegde processen.'],
                ['title' => 'Werving en beoordeling', 'text' => 'Volg kandidaten en beoordelingsperioden in hetzelfde systeem.'],
            ],
        ],
        'accounting' => [
            'slug' => 'boekhouding',
            'headline' => 'Boekhouding',
            'tagline' => 'Volledige boekhouding met dubbel boekhouden.',
            'summary' => 'Rekeningschema, journaalposten, proefbalans, grootboek, jaarrekeningrapporten, periodeafsluiting en afstemming.',
            'seo_title' => 'Boekhoudmodule: rekeningschema en grootboek',
            'body' => '<p>De boekhoudmodule bouwt op de financiële basis van het basispakket een dubbel grootboek. Mutaties uit verkoop- en inkoopdocumenten worden overgenomen in journaalposten.</p><h2>Wat u kunt doen</h2><ul><li>Het rekeningschema aanpassen aan uw bedrijf</li><li>Journaalposten invoeren en de proefbalans en het grootboek afdrukken</li><li>Perioden afsluiten en rekeningafstemmingen volgen</li></ul><p>In een afgesloten periode kan niets met terugwerkende kracht worden geboekt; correcties gebeuren met een tegenboeking.</p>',
            'features' => [
                ['title' => 'Rekeningschema', 'text' => 'Bouw de rekeningstructuur op maat van uw bedrijf en pas haar aan.'],
                ['title' => 'Boekingen en grootboek', 'text' => 'Voer journaalposten in en haal grootboek en proefbalans direct op.'],
                ['title' => 'Financiële overzichten', 'text' => 'Maak rapporten zoals de balans en de winst-en-verliesrekening uit de boekingen.'],
                ['title' => 'Periodeafsluiting en afstemming', 'text' => 'Vergrendel de periode en controleer rekeningafstemmingen regelmatig.'],
            ],
        ],
        'automation' => [
            'slug' => 'automatisering',
            'headline' => 'Automatisering',
            'tagline' => 'Breng terugkerend werk onder regels.',
            'summary' => 'Automatiseer terugkerend werk met een regelmotor, workflows, geplande taken en webhooks.',
            'seo_title' => 'Automatiseringsmodule: regels, workflows, webhooks',
            'body' => '<p>De automatiseringsmodule maakt van “als dit gebeurt, doe dan dat” regels. Zonder code te schrijven laat u een melding, een taak of een wijziging van een record uitvoeren zodra de voorwaarden die u definieert zijn vervuld.</p><h2>Wat u kunt doen</h2><ul><li>Voorwaardelijke regels en workflows met meerdere stappen opzetten</li><li>Taken plannen op vaste tijden en dagen</li><li>Gebeurtenissen met webhooks doorgeven aan andere systemen</li></ul><p>Regelsjablonen helpen u snel op weg met de meest voorkomende scenario’s.</p>',
            'features' => [
                ['title' => 'Regelmotor', 'text' => 'Laat handelingen vanzelf verlopen met regels van voorwaarden en acties.'],
                ['title' => 'Werkprocessen', 'text' => 'Leg processen met meerdere stappen vast, op volgorde en met goedkeuringsmomenten.'],
                ['title' => 'Geplande taken', 'text' => 'Voer rapporten, herinneringen en controles uit op de tijden die u kiest.'],
                ['title' => 'Webhook-koppelingen', 'text' => 'Geef gebeurtenissen in het systeem meteen door aan externe applicaties.'],
            ],
        ],
        'project' => [
            'slug' => 'projectbeheer',
            'headline' => 'Projectbeheer',
            'tagline' => 'Beheer projecten met taken, uren en bestanden.',
            'summary' => 'Projecten, taken, urenregistratie, projectbestanden en een Gantt-weergave in één module.',
            'seo_title' => 'Projectmodule: taken, uren en Gantt',
            'body' => '<p>De projectmodule verdeelt klantgebonden werk in taken en houdt tijd, verantwoordelijke en bestanden van elke taak op één plek. De Gantt-weergave toont het verloop van het project op de kalender.</p><h2>Wat u kunt doen</h2><ul><li>Projecten opdelen in taken en verantwoordelijken</li><li>Gewerkte tijd vastleggen en aan het project koppelen</li><li>Projectbestanden bewaren bij de bijbehorende taak</li></ul><p>Projecten zijn gekoppeld aan klantdossiers; u bereikt ze via de klantkaart.</p>',
            'features' => [
                ['title' => 'Projecten en taken', 'text' => 'Verdeel het project in taken en wijs verantwoordelijken en einddatums toe.'],
                ['title' => 'Urenregistratie', 'text' => 'Boek gewerkte tijd op een taak en volg de projectkosten.'],
                ['title' => 'Projectbestanden', 'text' => 'Bewaar documenten en tekeningen in het betreffende project en de taak.'],
                ['title' => 'Gantt-weergave', 'text' => 'Volg de volgorde en afhankelijkheden van taken op de kalender.'],
            ],
        ],
    ],
];
