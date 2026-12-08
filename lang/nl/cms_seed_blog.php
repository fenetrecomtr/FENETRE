<?php

/*
| Startinhoud van de blog: zes artikelen over ERP- en CRM-software, licenties, updates en praktische tips.
| Wordt eenmalig bij de eerste installatie door `CmsBlogSeeder` geschreven; daarna worden de artikelen in het paneel beheerd.
| `[[pagina]]`-markeringen worden het adres van systeempagina’s.
*/

return [
    'posts' => [
        'erp_and_crm' => [
            'headline' => 'Wat er verandert als ERP en CRM op één platform draaien',
            'slug' => 'erp-en-crm-op-een-platform',
            'excerpt' => 'De verborgen kosten van ERP en CRM in aparte hulpmiddelen en de praktische voordelen van beide samenbrengen op één platform.',
            'body' => '<p>Veel bedrijven bewaren klantgegevens in het ene hulpmiddel en orders en facturen in het andere. De eerste maanden geeft dat weinig problemen, maar naarmate de gegevens groeien verschijnt dezelfde klant op drie plekken in drie verschillende vormen.</p><h2>Problemen die zich met twee hulpmiddelen herhalen</h2><ul><li>Adres en belastinggegevens van dezelfde klant staan op verschillende plekken anders geschreven.</li><li>Verkoop ziet de betalingsachterstand niet en incasso ziet de openstaande offerte niet.</li><li>Rapporten ontstaan door handmatig samenvoegen, en elke handmatige samenvoeging is een nieuwe bron van fouten.</li></ul><h2>Wat één platform oplevert</h2><p>De CRM-kant beheert klant, contactpersonen en gespreksgeschiedenis; de ERP-kant offerte, order, voorraad en factuur. Gebruiken beide hetzelfde klantdossier, dan ziet wie een offerte maakt het openstaande saldo van de klant, en wie de betaling opvolgt het laatste gesprek, op hetzelfde scherm.</p><h2>Waar u bij de overstap op moet letten</h2><p>Maak eerst de klant- en productgegevens schoon en neem daarna de openstaande documenten over. Wat elk onderdeel omvat, ziet u op de pagina’s over <a href="[[erp]]">ERP</a> en <a href="[[crm]]">CRM</a>.</p>',
            'callout_title' => 'Begin klein',
            'callout_text' => 'Begin met klanten en verkoopdocumenten en schakel voorraad en financiën in de volgende stap in. Zo went het team makkelijker aan de nieuwe werkwijze.',
        ],
        'self_hosted_licensing' => [
            'headline' => 'Licenties voor software op eigen server: sleutel, domein en coulanceperiode',
            'slug' => 'licenties-voor-software-op-eigen-server',
            'excerpt' => 'Hoe een licentie werkt bij software op uw eigen server en wat er wel en niet met de licentieserver wordt uitgewisseld.',
            'body' => '<p>Ook als de software op uw eigen server draait, moet de leverancier kunnen weten of een licentie geldig is. Dat doet de licentiesleutel, en die werkt in een paar eenvoudige stappen.</p><h2>Activatie en domeinkoppeling</h2><p>Tijdens de installatie voert u de licentiesleutel in. De software stuurt de sleutel en uw domeinnaam naar de licentieserver, die beide bevestigt en de sleutel aan dat domein koppelt. Op een ander domein is dezelfde sleutel niet te activeren.</p><h2>Regelmatige controle en coulanceperiode</h2><p>Na de activatie controleert de software de licentie met regelmaat en bewaart het resultaat, inclusief de modules die uw licentie dekt. Is de licentieserver een tijd onbereikbaar, dan blijft de software werken op de laatste geslaagde controle. Pas na afloop van de coulanceperiode worden gelicentieerde modules vergrendeld, terwijl de kern blijft draaien.</p><h2>Wat wordt uitgewisseld</h2><ul><li>De licentiesleutel en de domeinnaam</li><li>Het versienummer van de installatie</li></ul><p>Klantgegevens, facturen en andere bedrijfsgegevens maken geen deel uit van deze uitwisseling; ze blijven op uw server.</p><h2>Praktisch advies</h2><p>Kies vóór de activatie een vast domein en informeer de leverancier voordat u overstapt, zodat de koppeling kan worden gewijzigd. Wat elk pakket omvat, staat op de <a href="[[pricing]]">prijzenpagina</a>.</p>',
            'callout_title' => 'Plan een domeinwijziging vooraf',
            'callout_text' => 'Voor een verhuizing naar een nieuw domein of een testkopie is bij de leverancier een licentiewijziging nodig. Vraag het vóór de verhuizing, niet erna.',
        ],
        'safe_updates' => [
            'headline' => 'Updates met één klik zonder zorgen: wat een veilige update inhoudt',
            'slug' => 'updates-met-een-klik-zonder-zorgen',
            'excerpt' => 'Een update met één klik is zo goed als het vangnet erachter. Dit zijn de stappen van een betrouwbaar updateproces.',
            'body' => '<p>„Update“ is het woord waar ondernemers het meest tegenop zien, want een mislukte update kan het hele bedrijf stilleggen. Een veilig proces maakt van die knop iets alledaags. Deze stappen dragen daaraan bij.</p><h2>Vóór de update</h2><ul><li>Een volledige back-up van database en bestanden, met een controlesom zodat de back-up te controleren is</li><li>Onderhoudsmodus, zodat niemand halverwege gegevens schrijft</li></ul><h2>Tijdens de update</h2><ul><li>Het pakket downloaden en de handtekening controleren voordat er iets wordt aangeraakt</li><li>Configuratie en geüploade bestanden beschermen zodat ze nooit worden overschreven</li><li>De databasewijzigingen toepassen en caches legen</li></ul><h2>Na de update</h2><p>Een gezondheidscontrole bevestigt dat de applicatie start en de database antwoordt. Mislukt de controle, dan herstelt het proces de vorige versie in plaats van u met een half bijgewerkt systeem achter te laten.</p><h2>Wat u zelf kunt toevoegen</h2><p>Ook bij een veilig proces geldt: werk buiten werktijd bij, bewaar minstens één oudere back-up en lees eerst de release-opmerkingen. Heeft u een testkopie, probeer de update dan eerst daar.</p>',
            'callout_title' => 'Bewaar een oudere back-up',
            'callout_text' => 'Automatische back-ups zijn een vangnet, geen archief. Kopieer vóór elke grote versie een recente back-up naar een andere locatie.',
        ],
        'multi_currency' => [
            'headline' => 'Prijzen in lira, dollar, euro en pond zonder marge te verliezen',
            'slug' => 'prijzen-in-meerdere-valuta-zonder-marge-te-verliezen',
            'excerpt' => 'Hoe u prijzen en documenten consistent houdt als u in meerdere valuta verkoopt en de koersen elke dag bewegen.',
            'body' => '<p>Verkopen in meerdere valuta is eenvoudig, totdat de koers tussen offerte en betaling beweegt. Een paar gewoonten houden dat onder controle.</p><h2>Leg de koers vast in het document</h2><p>Een document moet zijn valuta, de koers van die dag en het omgerekende bedrag bewaren. Wordt de koers pas later opgezocht, dan veranderen oude facturen bij elke koerswijziging en sluiten uw boeken niet meer aan op wat u heeft uitgegeven.</p><h2>Ververs koersen regelmatig</h2><p>Koersen die één keer per week worden bijgewerkt, zijn te traag voor volatiele valuta. Elk uur bijwerken vanuit een betrouwbare bron zoals de centrale bank is een praktische middenweg.</p><h2>Reken een veiligheidsmarge</h2><p>Een klein percentage bovenop de opgehaalde koers beschermt u tegen het verschil tussen de gepubliceerde koers en de koers die uw bank daadwerkelijk hanteert. Stel het per valuta in, want de spread is niet voor elk paar gelijk.</p><h2>Ontvang een melding bij plotselinge bewegingen</h2><p>Een scherpe sprong verdient aandacht voordat die uw prijslijst bereikt. Een melding zodra een koers een drempel overschrijdt, geeft u tijd om te reageren.</p><p>Het platform ondersteunt Turkse lira, Amerikaanse dollars, euro’s en ponden met deze ideeën ingebouwd; de bredere omvang vindt u op de <a href="[[erp]]">ERP-pagina</a>.</p>',
            'callout_title' => 'Reken oude documenten nooit opnieuw door',
            'callout_text' => 'Een geboekte factuur behoudt de koers van zijn dag. Correcties gebeuren met een annulering en een tegenboeking, niet door een nieuwe koers toe te passen.',
        ],
        'spreadsheet_migration' => [
            'headline' => 'Checklist voor de overstap van spreadsheets naar een ERP',
            'slug' => 'checklist-overstap-van-spreadsheets-naar-erp',
            'excerpt' => 'Een checklist in stappen om spreadsheets door een ERP te vervangen zonder het bedrijf een week stil te leggen.',
            'body' => '<p>Spreadsheets zijn een goed begin, maar op den duur geen goede plek voor orders, voorraad en facturen. De overstap gaat makkelijker als u hem behandelt als een project met duidelijke stappen.</p><h2>1. Inventariseer uw bronnen</h2><p>Schrijf elke spreadsheet op, wie de eigenaar is en wat ze voedt. De meeste bedrijven vinden zo vergeten bestanden.</p><h2>2. Maak de stamgegevens schoon</h2><p>Voeg dubbele klanten samen, corrigeer productnamen en kies per product één maateenheid. Schone gegevens op dag één zijn meer waard dan elk importprogramma.</p><h2>3. Bepaal nummering en openingssaldi</h2><p>Kies het formaat van de documentnummers en spreek af vanaf welke datum beginvoorraad en klantsaldi worden overgenomen.</p><h2>4. Draai een pilot</h2><p>Kies een productlijn of een team en werk twee weken in het nieuwe systeem. Verzamel wat mensen in verwarring brengt.</p><h2>5. Werk parallel en schakel dan over</h2><p>Houd de oude bestanden alleen-lezen terwijl u resultaten vergelijkt, bepaal dan een duidelijke overschakeldatum en deel die met iedereen.</p><h2>6. Train vroeg</h2><p>Korte sessies per rol werken beter dan één lange sessie voor iedereen.</p><p>Wilt u uw eigen situatie bespreken, dan kunt u <a href="[[contact]]">contact met ons opnemen</a>.</p>',
            'callout_title' => 'Neem niet alles over',
            'callout_text' => 'Neem openstaande documenten en actuele saldi over, geen tien jaar historie. Bewaar de oude bestanden als archief.',
        ],
        'business_portals' => [
            'headline' => 'Waarom klanten, partners en leveranciers een eigen inlog verdienen',
            'slug' => 'waarom-betrokkenen-een-eigen-inlog-verdienen',
            'excerpt' => 'Aparte portalen verminderen telefoontjes en e-mails en houden elke partij weg van gegevens die niet de hunne zijn.',
            'body' => '<p>Veel dagelijkse vragen zijn dezelfde: waar is mijn bestelling, kan ik een kopie van de factuur krijgen, wat is de stand van mijn verzoek? Met een portaal kunnen betrokkenen die zelf beantwoorden.</p><h2>Wie heeft wat nodig</h2><ul><li>Klanten volgen hun orders, facturen en servicebezoeken.</li><li>Partners beheren hun eigen klanten en subpartners en zien hun eigen prijsregels.</li><li>Leveranciers zien hun inkooporders en leveringsgegevens.</li><li>Buitendienstmedewerkers zien hun taken en bezoeken op een telefoon.</li></ul><h2>Waarom aparte inlogs ertoe doen</h2><p>Eén gedeeld scherm met verborgen menu’s is moeilijk te beveiligen. Een apart portaal per groep, elk met een eigen inlogscherm, maakt de grens duidelijk: een klant komt nooit bij de gegevens van een partner, omdat die gegevens simpelweg geen deel van zijn portaal zijn.</p><h2>Hoe begint u</h2><p>Begin met de groep die u de meeste vragen stuurt, meestal de klanten. Controleer de rechten met een testaccount voordat u iemand uitnodigt. Hoe de <a href="[[crm]]">CRM</a> de toegang van klanten en partners regelt, kunt u daar nalezen.</p>',
            'callout_title' => 'Test met een proefaccount',
            'callout_text' => 'Log voordat u echte gebruikers uitnodigt in met een testaccount van elk type en loop na wat daar zichtbaar is.',
        ],
    ],
];
