<?php

/*
| Startinhoud van de openbare website: home-, ERP-, CRM- en over-onspagina, veelgestelde vragen, bijschriften, auteur en blogindeling.
| Wordt eenmalig bij de eerste installatie door `CmsContentSeeder` geschreven; daarna wordt de inhoud in het paneel beheerd.
| `[[pagina]]`-markeringen worden het adres van systeempagina’s, `:brand` de merknaam (uit de instellingen).
*/

return [
    'images' => [
        'home_overview' => 'Schematische weergave van het dashboardscherm',
        'erp_overview' => 'Schematische weergave van de ERP-verkooplijst en het dashboard',
        'crm_overview' => 'Schematische weergave van de CRM-klantkaart',
        'portals' => 'Schematische weergave van de startpagina van het klanten- en partnerportaal',
        'reports' => 'Schematische weergave van een rapport- en grafiekscherm',
        'erp_sales' => 'Schematische weergave van de lijst met verkoopdocumenten',
        'erp_stock' => 'Schematische weergave van het bord met voorraadmutaties',
        'crm_activities' => 'Schematische weergave van het bord met activiteiten en taken',
        'crm_portals' => 'Schematische weergave van de startpagina van het partnerportaal',
    ],

    'home' => [
        'seo_title' => 'ERP- en CRM-software: één platform op eigen server',
        'summary' => 'Breng verkoop, voorraad, financiën en klantrelaties samen op één platform. ERP- en CRM-software voor uw eigen server, in 5 talen en meerdere valuta.',
        'hero' => [
            'badge' => 'ERP en CRM op eigen server',
            'title' => 'Beheer uw hele bedrijf vanaf één platform',
            'subtitle' => 'Verkoop, voorraad, financiën, klantrelaties en partners op één plek. U installeert de software op uw eigen server en houdt zelf de regie over uw gegevens.',
            'primary' => 'Prijzen bekijken',
            'secondary' => 'Contact opnemen',
            'image_alt' => 'Schematische weergave van het dashboardscherm',
        ],
        'stats' => [
            'title' => 'Het platform in cijfers',
            'items' => [
                ['value' => '5', 'label' => 'Aparte portalen'],
                ['value' => '5', 'label' => 'Interfacetalen'],
                ['value' => '4', 'label' => 'Valuta'],
            ],
        ],
        'features' => [
            'title' => 'Alles wat uw bedrijf nodig heeft',
            'intro' => 'Het meeste dagelijkse werk draait op dezelfde kern, zodat u geen gegevens tussen losse hulpmiddelen hoeft over te zetten.',
            'items' => [
                ['title' => 'Klant- en partnerbeheer', 'text' => 'Klanten, partners en leveranciers staan in één register; contactpersonen, gesprekken en taken verzamelen zich op het dossier.'],
                ['title' => 'Van verkoop tot betaling', 'text' => 'Offerte, order, pakbon, factuur en betaling volgen één keten; elk document is genummerd en behoudt zijn geschiedenis.'],
                ['title' => 'Voorraad en magazijnen', 'text' => 'Magazijnen, partijen, tellingen, overboekingen en reserveringen op één plek; voorraadmutaties worden nooit verwijderd, correcties zijn nieuwe boekingen.'],
                ['title' => 'Een portaal voor elke betrokkene', 'text' => 'Uw klanten, partners, leveranciers en buitendienst krijgen elk een eigen inlog en zien alleen hun eigen gegevens.'],
                ['title' => 'Meerdere talen en valuta', 'text' => 'De interface is er in het Turks, Engels, Duits, Frans en Nederlands; prijzen werkt u uit in Turkse lira, dollar, euro en pond.'],
                ['title' => 'Beveiliging en traceerbaarheid', 'text' => 'Rolgebaseerde rechten, tweestapsverificatie en activiteitenlogboeken laten zien wie wat wanneer heeft gedaan.'],
            ],
        ],
        'steps' => [
            'title' => 'Zo werkt het',
            'items' => [
                ['title' => 'Kies een pakket en modules', 'text' => 'Kies het passende pakket en voeg modules zoals productie, boekhouding of personeelszaken toe wanneer u ze nodig heeft.'],
                ['title' => 'Installeer op uw eigen server', 'text' => 'Upload het pakket naar uw hostingruimte; de installatiewizard leidt u door de stappen voor database, beheerder en taal.'],
                ['title' => 'Activeer uw licentie', 'text' => 'De licentiesleutel wordt aan uw domein gekoppeld en de aangeschafte modules worden automatisch ingeschakeld.'],
                ['title' => 'Werk en blijf bij de tijd', 'text' => 'Nieuwe versies installeert u met één klik vanuit het beheerpaneel; eerst wordt een back-up gemaakt en bij problemen wordt de update teruggedraaid.'],
            ],
        ],
        'split_a' => [
            'title' => 'Een eigen inlog voor elke betrokkene',
            'text' => 'Beheerders, partners, klanten, leveranciers en buitendienst werken op dezelfde codebasis, maar zien nooit elkaars gegevens. Elk portaal heeft een eigen inlogscherm en een eigen huisstijl.',
            'bullets' => [
                'Partners beheren hun eigen klanten en subpartners',
                'Klanten volgen hun orders, facturen en servicebezoeken',
                'Buitendienstteams volgen taken en bezoeken vanaf hun telefoon',
            ],
            'cta' => 'Ontdek de CRM',
        ],
        'split_b' => [
            'title' => 'Rapporten en direct zoeken',
            'text' => 'Het dashboard toont de stand van zaken in één oogopslag. Is meer detail nodig, dan nemen filters, exports en de algemene zoekfunctie het over.',
            'bullets' => [
                'Filteren op meerdere voorwaarden en opgeslagen filters in elke lijst',
                'Lange rapporten worden op de achtergrond opgesteld',
                'Direct zoeken in alle gegevens met Ctrl+K of Cmd+K',
            ],
            'cta' => 'Ontdek de ERP',
        ],
        'gallery' => ['title' => 'Een blik in het platform'],
        'modules' => [
            'title' => 'Modules die meegroeien met uw behoefte',
            'intro' => 'De basisfuncties zijn in elke licentie inbegrepen. Gebieden zoals productie, boekhouding of personeelszaken schakelt u in met aparte modules; de gegevens van een module worden bij uitschakelen nooit verwijderd.',
        ],
        'posts' => ['title' => 'Nieuw op de blog'],
        'faq' => [
            'title' => 'Veelgestelde vragen',
            'intro' => 'De vragen die wij het vaakst krijgen over installatie, licentie en dagelijks gebruik.',
        ],
        'cta' => [
            'title' => 'Klaar om het op uw eigen server te proberen?',
            'text' => 'Vertel ons wat u nodig heeft, dan bepalen we samen het passende pakket en de installatiestappen.',
            'primary' => 'Contact opnemen',
            'secondary' => 'Prijzen bekijken',
        ],
    ],

    'erp' => [
        'seo_title' => 'ERP-software: verkoop, voorraad en financiën in één',
        'summary' => 'Beheer offertes, orders, facturen, voorraad en financiële basis in één ERP. Genummerde documenten, onveranderlijke boekingen, gegevens op uw eigen server.',
        'hero' => [
            'badge' => 'ERP',
            'title' => 'De ruggengraat: verkoop, voorraad en financiën',
            'subtitle' => 'Uw documenten blijven geordend, uw boekingen onveranderd en uw gegevens op uw eigen server. Stuur de dagelijkse gang van zaken aan vanaf één scherm.',
            'primary' => 'Prijzen bekijken',
            'secondary' => 'Contact opnemen',
        ],
        'intro' => [
            'eyebrow' => 'Waarom deze ERP?',
            'title' => 'Geordende documenten, onveranderlijke boekingen',
            'text' => 'Elk document doorloopt vaste stappen, van concept tot geboekt. Een geboekt document wordt nooit aangepast; correcties verlopen via annulering en een tegenboeking, zodat de geschiedenis altijd controleerbaar blijft.',
        ],
        'features' => [
            'title' => 'Wat de ERP omvat',
            'intro' => 'Deze onderdelen zitten in het basispakket; extra modules bouwen daarop voort.',
            'items' => [
                ['title' => 'Verkoopdocumenten', 'text' => 'Offertes, orders, pakbonnen, facturen en retouren, met goedkeuringsstromen en sluitende documentnummers.'],
                ['title' => 'Inkoop', 'text' => 'Leveranciersorders, goederenontvangst en inkoopretouren lopen mee met de voorraad.'],
                ['title' => 'Voorraad en magazijnen', 'text' => 'Meerdere magazijnen, partij- en eenhedenbeheer, tellingen, overboekingen en reserveringen.'],
                ['title' => 'Productcatalogus', 'text' => 'Producten, varianten en maateenheden in één catalogus; prijsregels kunnen per partner verschillen.'],
                ['title' => 'Financiële basis', 'text' => 'Kas- en bankmutaties, btw en debiteurenrekeningen; saldi worden altijd uit de mutaties berekend.'],
                ['title' => 'Rapporten', 'text' => 'Kant-en-klare rapporten, filters en exports; lange rapporten worden op de achtergrond opgesteld.'],
                ['title' => 'Goedkeuringen en meldingen', 'text' => 'Wat op goedkeuring wacht, komt bij de juiste persoon terecht; meldingen verschijnen in de applicatie en per e-mail.'],
                ['title' => 'Direct zoeken', 'text' => 'Vind klanten, documenten en producten in één veld met Ctrl+K of Cmd+K.'],
            ],
        ],
        'split_a' => [
            'title' => 'Eén keten van offerte tot betaling',
            'text' => 'Verkoopdocumenten vloeien uit elkaar voort: een offerte wordt een order, een order een pakbon, een pakbon een factuur. Dezelfde gegevens typt u nooit twee keer.',
            'bullets' => [
                'Een eigen nummerreeks voor elk documenttype',
                'Documenten die goedkeuring vragen gaan naar de bevoegde persoon',
                'Een geboekt document verandert niet; annuleren gebeurt met een tegenboeking',
                'Betalingsherinneringen en betaallinks',
            ],
            'cta' => 'Prijzen bekijken',
        ],
        'split_b' => [
            'title' => 'Voorraadmutaties zijn altijd traceerbaar',
            'text' => 'Voorraad is geen getal in een kolom, maar de som van mutaties. Daarom kan elke eenheid laten zien waar die vandaan kwam en waar die naartoe is gegaan.',
            'bullets' => [
                'Volgen per magazijn, partij en serienummer',
                'Tellingsverschillen worden met een aparte mutatie gecorrigeerd',
                'Overboekingen tussen magazijnen en reserveringen',
                'Waarschuwingen bij minimumvoorraad',
            ],
            'cta' => 'Bekijk de modules',
        ],
        'steps' => [
            'title' => 'De verkoopketen',
            'items' => [
                ['title' => 'Offerte', 'text' => 'De offerte voor de klant wordt opgesteld met prijs, betalingstermijn en geldigheidsduur.'],
                ['title' => 'Verkooporder', 'text' => 'Een goedgekeurde offerte wordt met één klik een order en de voorraad wordt gereserveerd.'],
                ['title' => 'Pakbon', 'text' => 'De levering wordt met een pakbon vastgelegd en gaat van de voorraad af.'],
                ['title' => 'Factuur', 'text' => 'De factuur ontstaat uit de pakbon; belasting en valuta worden in het document vastgelegd.'],
                ['title' => 'Betaling', 'text' => 'De betaling wordt aan de factuur gekoppeld; het klantsaldo wordt uit de mutaties berekend.'],
            ],
        ],
        'gallery' => ['title' => 'Voorbeelden uit de ERP-schermen'],
        'callout' => [
            'title' => 'Draait op uw eigen server',
            'body' => 'De ERP wordt op uw hostingruimte geïnstalleerd en uw gegevens blijven bij u. De licentiesleutel communiceert alleen voor activatie en updates met de licentieserver; is die server onbereikbaar, dan blijft de software een beperkte tijd werken op de laatste controle.',
        ],
        'cta' => [
            'title' => 'Toets de ERP aan uw eigen werkwijze',
            'text' => 'Beschrijf hoe u werkt, dan bekijken we samen welk pakket en welke modules passen.',
            'primary' => 'Contact opnemen',
            'secondary' => 'Prijzen bekijken',
        ],
    ],

    'crm' => [
        'seo_title' => 'CRM-software: klanten, partners en support',
        'summary' => 'Klantkaart, gespreksgeschiedenis, taken, partnerportaal en supporttickets in één CRM. Het werkt met dezelfde gegevens als verkoop en financiën.',
        'hero' => [
            'badge' => 'CRM',
            'title' => 'Ken elke klant in één dossier',
            'subtitle' => 'Wie sprak wat en wanneer, welke offerte staat open, welke betaling is nog niet binnen? De antwoorden staan op de klantkaart, in hetzelfde dossier als verkoop en financiën.',
            'primary' => 'Prijzen bekijken',
            'secondary' => 'Contact opnemen',
        ],
        'intro' => [
            'eyebrow' => 'Eén bron',
            'title' => 'CRM en ERP gebruiken dezelfde klant',
            'text' => 'Klantgegevens worden één keer ingevoerd. Wie een offerte maakt, een factuur uitschrijft of een supportticket behandelt, ziet hetzelfde actuele dossier.',
        ],
        'features' => [
            'title' => 'Wat de CRM omvat',
            'intro' => 'De hulpmiddelen voor de dagelijkse klantrelatie zitten in het basispakket.',
            'items' => [
                ['title' => 'Klantkaart', 'text' => 'Saldo, openstaande documenten, gesprekken en notities komen samen op één kaart.'],
                ['title' => 'Contactpersonen en adressen', 'text' => 'Een klant kan meerdere contactpersonen, adressen en communicatiekanalen hebben.'],
                ['title' => 'Activiteiten en taken', 'text' => 'Leg gesprekken, telefoontjes en bezoeken vast en wijs opvolging als taak toe aan de verantwoordelijke.'],
                ['title' => 'Partnerbeheer', 'text' => 'Partners en subpartners beheren hun eigen klanten vanuit een apart portaal.'],
                ['title' => 'Supporttickets', 'text' => 'Verzamel klantvragen in wachtrijen, wijs ze toe en volg de oplostijden.'],
                ['title' => 'Communicatiemiddelen', 'text' => 'E-mails en sms’jes versturen, sjablonen en campagnes beheert u vanuit het klantdossier.'],
            ],
        ],
        'split_a' => [
            'title' => 'Van gesprek naar taak: er gaat niets verloren',
            'text' => 'Elk contact wordt op de klantkaart vastgelegd. Wat opvolging nodig heeft, wordt als taak toegewezen en verschijnt in de lijst van de verantwoordelijke.',
            'bullets' => [
                'Activiteitengeschiedenis op een tijdlijn',
                'Taken en agenda op één plek',
                'Waarschuwing voor dubbele klanten bij het invoeren',
                'Een verantwoordelijke voor elke klant',
            ],
            'cta' => 'Ontdek de ERP',
        ],
        'split_b' => [
            'title' => 'Klanten- en partnerportalen',
            'text' => 'Uw klanten zien hun orders, facturen en servicebezoeken via hun eigen inlog. Partners beheren hun eigen klanten en subpartners.',
            'bullets' => [
                'Inloggen met telefoonnummer of e-mailadres',
                'Elk portaal heeft een eigen huisstijl en inlogscherm',
                'Geen toegang tot de gegevens van een ander portaal',
                'Prijs- en kortingsregels per partner',
            ],
            'cta' => 'Bekijk de modules',
        ],
        'gallery' => ['title' => 'Voorbeelden uit de CRM-schermen'],
        'callout' => [
            'title' => 'Van meetaanvraag tot order',
            'body' => 'Met de module Meetaanvragen neemt een partner ter plaatse de maten op en voert de aanvraag in; die wordt een conceptofferte en, na goedkeuring, een order.',
        ],
        'cta' => [
            'title' => 'Breng orde in uw klantrelaties',
            'text' => 'Vertel ons over uw huidige klantenlijst en werkwijze, dan plannen we de overstap samen.',
            'primary' => 'Contact opnemen',
            'secondary' => 'Prijzen bekijken',
        ],
    ],

    'about' => [
        'seo_title' => 'Over ons: ERP en CRM op uw eigen server',
        'summary' => 'Wij ontwikkelen ERP- en CRM-software met licentie, die op uw eigen server draait en regelmatig wordt bijgewerkt. Maak kennis met onze uitgangspunten en aanpak.',
        'story' => [
            'body' => '<p>:brand is ERP- en CRM-software waarmee bedrijven verkoop, voorraad, financiën en klantrelaties op één plek beheren. Wij bieden het product niet aan als cloudabonnement, maar als applicatie met licentie die u op uw eigen server installeert.</p><h2>Waarom uw eigen server?</h2><p>Voor veel bedrijven zijn klant- en financiële gegevens het waardevolste bezit. Installeert u de software op uw eigen hostingruimte, dan bepaalt u waar de gegevens staan, wie erbij kan en wanneer er een back-up wordt gemaakt. De licentieserver komt alleen in beeld om de sleutel te controleren en updates te leveren.</p><h2>Hoe wij werken</h2><p>Wij hebben het product ontworpen als een kern met apart in licentie gegeven modules. U begint klein en voegt gebieden zoals productie, boekhouding of personeelszaken toe naarmate uw behoefte groeit. De interface verschijnt in vijf talen; elke vertaling wordt geschreven en gecontroleerd voor moedertaalsprekers.</p><p>Prijzen, omvang en installatiestappen delen wij openlijk op de <a href="[[pricing]]">prijzenpagina</a>. Voor vragen kunt u ons altijd <a href="[[contact]]">een bericht sturen</a>.</p>',
        ],
        'principles' => [
            'title' => 'Onze uitgangspunten',
            'items' => [
                ['title' => 'Uw gegevens zijn van u', 'text' => 'Uw gegevens blijven op uw server; exporteren en back-ups maken doet u zelf.'],
                ['title' => 'Natuurlijke tekst in elke taal', 'text' => 'Turkse, Engelse, Duitse, Franse en Nederlandse teksten zijn zo geschreven dat ze niet als vertaling klinken.'],
                ['title' => 'Transparante licenties', 'text' => 'Welke modules een licentie omvat en waarvoor u betaalt, is vanaf het begin duidelijk.'],
                ['title' => 'Veilige updates', 'text' => 'Voor elke update wordt een back-up gemaakt en bij een mislukte controle wordt de vorige versie hersteld.'],
            ],
        ],
        'cta' => [
            'title' => 'Laten we samenwerken',
            'text' => 'Deel uw werkwijze en verwachtingen, dan bepalen we samen de juiste inrichting.',
            'primary' => 'Contact opnemen',
            'secondary' => 'Prijzen bekijken',
        ],
    ],

    'faq' => [
        'group_name' => 'Algemene vragen',
        'items' => [
            [
                'question' => 'Hoe wordt de software geïnstalleerd?',
                'answer' => '<p>U uploadt het pakket naar uw hostingruimte en opent de installatiewizard in de browser. De wizard controleert de systeemeisen en vraagt stap voor stap naar database, beheerdersaccount en taal. Kennis van de opdrachtregel is niet nodig.</p>',
            ],
            [
                'question' => 'Waar worden mijn gegevens opgeslagen?',
                'answer' => '<p>De gegevens staan in de database en de bestandsruimte van uw eigen server. Met de licentieserver worden alleen de licentiesleutel, de domeinnaam en versiegegevens uitgewisseld.</p>',
            ],
            [
                'question' => 'Hoe werkt de licentie?',
                'answer' => '<p>De licentiesleutel wordt bij de eerste activatie aan uw domein gekoppeld. De software controleert de licentie regelmatig en bewaart het resultaat; is de licentieserver tijdelijk onbereikbaar, dan blijft ze werken op de laatste controle.</p>',
            ],
            [
                'question' => 'Hoe verlopen updates?',
                'answer' => '<p>De updatepagina in het beheerpaneel toont de nieuwe versie. De met één klik gestarte procedure maakt eerst een back-up, controleert het ondertekende pakket, werkt bestanden en database bij en voert een gezondheidscontrole uit. Mislukt die, dan wordt de vorige versie hersteld.</p>',
            ],
            [
                'question' => 'Kan ik later modules toevoegen?',
                'answer' => '<p>Ja. De basisfuncties zijn in elke licentie inbegrepen; modules zoals productie, boekhouding of personeelszaken krijgen een aparte licentie en zijn op elk moment toe te voegen. Schakelt u een module uit, dan worden de gegevens niet verwijderd, en bij opnieuw inschakelen gaat u verder waar u gebleven was.</p>',
            ],
            [
                'question' => 'Welke talen en valuta worden ondersteund?',
                'answer' => '<p>De interface is beschikbaar in het Turks, Engels, Duits, Frans en Nederlands; elke gebruiker kiest zijn taal in het profiel. Documenten kunt u opmaken in Turkse lira, Amerikaanse dollars, euro’s en ponden.</p>',
            ],
            [
                'question' => 'Kunnen mijn klanten en partners inloggen?',
                'answer' => '<p>Ja. Er zijn aparte portalen voor klanten, partners, leveranciers en buitendienst. Elk portaal heeft een eigen inlogscherm en gebruikers zien alleen hun eigen gegevens.</p>',
            ],
            [
                'question' => 'Kan ik het op telefoon en tablet gebruiken?',
                'answer' => '<p>Ja. De applicatie draait in de browser en kan als app op een telefoon, tablet of computer worden geïnstalleerd. Een aparte app uit een winkel is niet nodig.</p>',
            ],
            [
                'question' => 'Kunnen facturen en andere documenten worden verwijderd?',
                'answer' => '<p>Geboekte financiële documenten worden niet verwijderd en niet gewijzigd. Om een fout te herstellen wordt het document geannuleerd en ontstaat een tegenboeking, zodat de geschiedenis controleerbaar blijft.</p>',
            ],
            [
                'question' => 'Hoe krijg ik technische ondersteuning?',
                'answer' => '<p>U kunt in uw klantomgeving een supportticket aanmaken of ons via de <a href="[[contact]]">contactpagina</a> een bericht sturen. Tickets worden in een wachtrij gevolgd en wij antwoorden per e-mail.</p>',
            ],
        ],
    ],

    'screens' => [
        'erp_dashboard' => ['caption' => 'Dashboard met een samenvatting van verkoop en voorraad', 'alt' => 'Schematische weergave van een dashboard met kaarten en grafieken'],
        'erp_sales' => ['caption' => 'Lijst met verkoopdocumenten met status en bedragen', 'alt' => 'Schematische weergave van een documentenlijst per regel'],
        'erp_stock' => ['caption' => 'Bord met voorraadmutaties en magazijnstatus', 'alt' => 'Schematische weergave van een voorraadbord in kolommen'],
        'crm_customers' => ['caption' => 'Klantkaart met saldo en gesprekken bij elkaar', 'alt' => 'Schematische weergave van de klantkaart'],
        'crm_activities' => ['caption' => 'Bord met activiteiten en taken', 'alt' => 'Schematische weergave van een takenbord in kolommen'],
        'general_overview' => ['caption' => 'Dashboard met een samenvatting van het dagelijks werk', 'alt' => 'Schematische weergave van het dashboardscherm'],
        'general_portals' => ['caption' => 'Startpagina van het klanten- en partnerportaal', 'alt' => 'Schematische weergave van een portaalstartpagina'],
        'general_reports' => ['caption' => 'Rapportscherm met grafieken', 'alt' => 'Schematische weergave van een rapportscherm met grafieken en balken'],
    ],

    'author' => [
        'job_title' => 'Product- en ontwikkelteam',
        'bio' => 'Het team achter het product schrijft over zijn ervaring met ERP- en CRM-applicaties, licenties en updateprocessen.',
    ],

    'categories' => [
        'erp_crm' => ['name' => 'ERP en CRM', 'slug' => 'erp-en-crm', 'description' => 'Artikelen over hoe ERP- en CRM-software wordt gekozen, geïnstalleerd en gebruikt.'],
        'licensing' => ['name' => 'Licenties en updates', 'slug' => 'licenties-en-updates', 'description' => 'Licenties, domeinkoppeling en veilige updates voor software op uw eigen server.'],
        'tips' => ['name' => 'Praktische tips', 'slug' => 'praktische-tips', 'description' => 'Praktische adviezen en checklists die het dagelijks werk gemakkelijker maken.'],
    ],

    'tags' => [
        'erp' => ['name' => 'ERP', 'slug' => 'erp'],
        'crm' => ['name' => 'CRM', 'slug' => 'crm'],
        'licensing' => ['name' => 'Licenties', 'slug' => 'licenties'],
        'updates' => ['name' => 'Updates', 'slug' => 'updates'],
        'currency' => ['name' => 'Valuta', 'slug' => 'valuta'],
        'portals' => ['name' => 'Portalen', 'slug' => 'portalen'],
        'migration' => ['name' => 'Overstap', 'slug' => 'overstap'],
    ],
];
