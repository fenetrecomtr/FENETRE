<?php

/*
| Blog-Startinhalte: sechs Beiträge zu ERP- und CRM-Software, Lizenzierung, Updates und praktischen Tipps.
| Werden bei der Erstinstallation einmalig von `CmsBlogSeeder` geschrieben; danach werden die Beiträge im Panel gepflegt.
| `[[seite]]`-Marker werden zu Systemseiten-URLs.
*/

return [
    'posts' => [
        'erp_and_crm' => [
            'headline' => 'Was sich ändert, wenn ERP und CRM auf einer Plattform laufen',
            'slug' => 'erp-und-crm-auf-einer-plattform',
            'excerpt' => 'Die versteckten Kosten getrennter ERP- und CRM-Werkzeuge und die praktischen Vorteile, beide auf einer Plattform zusammenzuführen.',
            'body' => '<p>Viele Unternehmen führen Kundendaten in einem Werkzeug und Aufträge samt Rechnungen in einem anderen. In den ersten Monaten stört das kaum, doch mit wachsender Datenmenge taucht derselbe Kunde an drei Stellen in drei verschiedenen Schreibweisen auf.</p><h2>Probleme, die sich bei zwei Werkzeugen wiederholen</h2><ul><li>Adresse und Steuerdaten desselben Kunden stehen an verschiedenen Orten unterschiedlich.</li><li>Der Vertrieb sieht den Zahlungsverzug nicht, das Forderungsmanagement nicht das offene Angebot.</li><li>Berichte entstehen durch manuelles Zusammenführen, und jede manuelle Zusammenführung ist eine neue Fehlerquelle.</li></ul><h2>Was eine Plattform bietet</h2><p>Die CRM-Seite verwaltet Kunde, Kontakte und Gesprächsverlauf; die ERP-Seite Angebot, Auftrag, Lager und Rechnung. Nutzen beide denselben Kundendatensatz, sieht, wer ein Angebot erstellt, den offenen Saldo des Kunden, und wer die Zahlung nachverfolgt, das letzte Gespräch, jeweils auf demselben Bildschirm.</p><h2>Worauf Sie beim Umstieg achten sollten</h2><p>Bereinigen Sie zuerst Kunden- und Produktdaten und übernehmen Sie danach die offenen Belege. Was die einzelnen Bereiche abdecken, sehen Sie auf den Seiten zu <a href="[[erp]]">ERP</a> und <a href="[[crm]]">CRM</a>.</p>',
            'callout_title' => 'Klein anfangen',
            'callout_text' => 'Beginnen Sie mit Kunden und Verkaufsbelegen und schalten Sie Lager und Finanzen im nächsten Schritt frei. So gewöhnt sich das Team leichter an den neuen Ablauf.',
        ],
        'self_hosted_licensing' => [
            'headline' => 'Lizenzierung bei selbst gehosteter Software: Schlüssel, Domain und Kulanzfrist',
            'slug' => 'lizenzierung-bei-selbst-gehosteter-software',
            'excerpt' => 'Wie eine Lizenz bei Software auf dem eigenen Server funktioniert und was mit dem Lizenzserver ausgetauscht wird und was nicht.',
            'body' => '<p>Auch wenn die Software auf Ihrem eigenen Server läuft, muss der Hersteller wissen können, ob eine Lizenz gültig ist. Das leistet der Lizenzschlüssel, und er arbeitet in wenigen einfachen Schritten.</p><h2>Aktivierung und Domainbindung</h2><p>Bei der Installation tragen Sie den Lizenzschlüssel ein. Die Software sendet Schlüssel und Domainnamen an den Lizenzserver, der beides bestätigt und den Schlüssel an diese Domain bindet. Auf einer anderen Domain lässt sich derselbe Schlüssel nicht aktivieren.</p><h2>Regelmäßige Prüfung und Kulanzfrist</h2><p>Nach der Aktivierung prüft die Software die Lizenz in regelmäßigen Abständen und speichert das Ergebnis, einschließlich der Module, die Ihre Lizenz abdeckt. Ist der Lizenzserver eine Zeit lang nicht erreichbar, arbeitet die Software mit der letzten erfolgreichen Prüfung weiter. Erst nach Ablauf der Kulanzfrist sperren die lizenzierten Module, während der Kern weiterläuft.</p><h2>Was ausgetauscht wird</h2><ul><li>Lizenzschlüssel und Domainname</li><li>Die installierte Versionsnummer</li></ul><p>Kundendaten, Rechnungen und andere Geschäftsdaten gehören nicht zu diesem Austausch; sie bleiben auf Ihrem Server.</p><h2>Praktische Hinweise</h2><p>Wählen Sie vor der Aktivierung eine dauerhafte Domain, und informieren Sie den Hersteller vor einem Wechsel, damit die Bindung geändert werden kann. Was die einzelnen Tarife enthalten, steht auf der <a href="[[pricing]]">Preisseite</a>.</p>',
            'callout_title' => 'Domainwechsel rechtzeitig planen',
            'callout_text' => 'Für den Umzug auf eine neue Domain oder eine Testkopie ist auf Herstellerseite eine Lizenzänderung nötig. Fragen Sie vor dem Umzug, nicht danach.',
        ],
        'safe_updates' => [
            'headline' => 'Ein-Klick-Updates ohne Sorge: Was ein sicheres Update umfasst',
            'slug' => 'ein-klick-updates-ohne-sorge',
            'excerpt' => 'Ein Ein-Klick-Update ist nur so gut wie das Sicherheitsnetz dahinter. Diese Schritte sollte ein vertrauenswürdiger Update-Prozess enthalten.',
            'body' => '<p>„Update“ ist das Wort, das Geschäftsinhaber am meisten fürchten, denn ein misslungenes Update kann den ganzen Betrieb lahmlegen. Ein sicherer Prozess macht den Knopf unspektakulär. Diese Schritte tragen dazu bei.</p><h2>Vor dem Update</h2><ul><li>Eine vollständige Sicherung von Datenbank und Dateien, samt Prüfsumme, damit sich die Sicherung verifizieren lässt</li><li>Wartungsmodus, damit niemand mitten im Vorgang Daten schreibt</li></ul><h2>Während des Updates</h2><ul><li>Das Paket laden und die Signatur prüfen, bevor etwas angefasst wird</li><li>Konfiguration und hochgeladene Dateien schützen, sodass sie nie überschrieben werden</li><li>Die Datenbankänderungen anwenden und Zwischenspeicher leeren</li></ul><h2>Nach dem Update</h2><p>Eine Systemprüfung bestätigt, dass die Anwendung startet und die Datenbank antwortet. Schlägt die Prüfung fehl, stellt der Prozess die vorherige Version wieder her, statt Sie mit einem halb aktualisierten System zurückzulassen.</p><h2>Was Sie selbst ergänzen können</h2><p>Auch bei einem sicheren Prozess gilt: außerhalb der Arbeitszeit aktualisieren, mindestens eine ältere Sicherung aufbewahren und zuerst die Versionshinweise lesen. Wenn Sie eine Testkopie haben, probieren Sie das Update zuerst dort aus.</p>',
            'callout_title' => 'Eine ältere Sicherung aufbewahren',
            'callout_text' => 'Automatische Sicherungen sind ein Sicherheitsnetz, kein Archiv. Kopieren Sie vor jeder größeren Version eine aktuelle Sicherung an einen anderen Ort.',
        ],
        'multi_currency' => [
            'headline' => 'Preise in Lira, Dollar, Euro und Pfund, ohne Marge zu verlieren',
            'slug' => 'preise-in-mehreren-waehrungen-ohne-margenverlust',
            'excerpt' => 'Wie Sie Preise und Belege konsistent halten, wenn Sie in mehreren Währungen verkaufen und sich die Kurse täglich bewegen.',
            'body' => '<p>In mehreren Währungen zu verkaufen ist einfach, bis sich der Kurs zwischen Angebot und Zahlung bewegt. Ein paar Gewohnheiten halten das im Griff.</p><h2>Den Kurs im Beleg festhalten</h2><p>Ein Beleg sollte seine Währung, den an diesem Tag verwendeten Kurs und den umgerechneten Betrag speichern. Wird der Kurs erst später nachgeschlagen, ändern sich alte Rechnungen mit jeder Kursänderung, und Ihre Bücher stimmen nicht mehr mit dem überein, was Sie ausgestellt haben.</p><h2>Kurse regelmäßig aktualisieren</h2><p>Kurse, die nur einmal pro Woche aktualisiert werden, sind für volatile Währungen zu träge. Stündliche Aktualisierungen aus einer verlässlichen Quelle wie der Zentralbank sind ein praktischer Mittelweg.</p><h2>Einen Sicherheitsaufschlag einplanen</h2><p>Ein kleiner Prozentsatz auf den abgerufenen Kurs schützt Sie vor dem Abstand zwischen dem veröffentlichten Kurs und dem Kurs, den Ihre Bank tatsächlich anwendet. Legen Sie ihn je Währung fest, denn die Spanne ist nicht bei jedem Währungspaar gleich.</p><h2>Bei plötzlichen Bewegungen alarmiert werden</h2><p>Ein starker Sprung verdient Aufmerksamkeit, bevor er in Ihrer Preisliste ankommt. Ein Alarm bei Überschreiten eines Schwellenwerts verschafft Ihnen Zeit zu reagieren.</p><p>Die Plattform unterstützt Lira, US-Dollar, Euro und Pfund mit genau diesen Ideen; den größeren Umfang finden Sie auf der <a href="[[erp]]">ERP-Seite</a>.</p>',
            'callout_title' => 'Alte Belege nie neu berechnen',
            'callout_text' => 'Eine verbuchte Rechnung behält den Kurs ihres Tages. Korrekturen erfolgen per Stornierung und Gegenbuchung, nicht durch einen neuen Kurs.',
        ],
        'spreadsheet_migration' => [
            'headline' => 'Checkliste für den Umstieg von Tabellen auf ein ERP',
            'slug' => 'checkliste-umstieg-von-tabellen-auf-erp',
            'excerpt' => 'Eine Schritt-für-Schritt-Checkliste, um Tabellen durch ein ERP zu ersetzen, ohne den Betrieb eine Woche lang anzuhalten.',
            'body' => '<p>Tabellen sind ein guter Anfang, aber auf Dauer kein gutes Zuhause für Aufträge, Lager und Rechnungen. Der Umstieg fällt leichter, wenn Sie ihn als Projekt mit klaren Schritten behandeln.</p><h2>1. Quellen auflisten</h2><p>Notieren Sie jede Tabelle, ihren Verantwortlichen und was sie speist. Die meisten Unternehmen finden dabei vergessene Dateien.</p><h2>2. Stammdaten bereinigen</h2><p>Führen Sie doppelte Kunden zusammen, korrigieren Sie Produktnamen und legen Sie je Produkt eine Maßeinheit fest. Saubere Daten am ersten Tag sind mehr wert als jedes Importwerkzeug.</p><h2>3. Nummerierung und Eröffnungssalden festlegen</h2><p>Wählen Sie das Format der Belegnummern und einigen Sie sich auf den Stichtag, ab dem Anfangsbestand und Kundensalden übernommen werden.</p><h2>4. Einen Pilotbetrieb durchführen</h2><p>Wählen Sie eine Produktlinie oder ein Team und arbeiten Sie zwei Wochen im neuen System. Sammeln Sie, was die Menschen verwirrt.</p><h2>5. Parallel arbeiten, dann umschalten</h2><p>Halten Sie die alten Dateien schreibgeschützt, während Sie Ergebnisse vergleichen, legen Sie dann einen klaren Umschalttermin fest und teilen Sie ihn allen mit.</p><h2>6. Früh schulen</h2><p>Kurze Einheiten je Rolle wirken besser als eine lange Einheit für alle.</p><p>Wenn Sie Ihren eigenen Fall besprechen möchten, <a href="[[contact]]">nehmen Sie gern Kontakt auf</a>.</p>',
            'callout_title' => 'Nicht alles übernehmen',
            'callout_text' => 'Übernehmen Sie offene Belege und aktuelle Salden, nicht zehn Jahre Historie. Bewahren Sie die alten Dateien als Archiv auf.',
        ],
        'business_portals' => [
            'headline' => 'Warum Kunden, Partner und Lieferanten einen eigenen Zugang verdienen',
            'slug' => 'warum-beteiligte-einen-eigenen-zugang-brauchen',
            'excerpt' => 'Getrennte Portale verringern Telefonate und E-Mails und halten jede Seite von Daten fern, die sie nichts angehen.',
            'body' => '<p>Viele alltägliche Fragen sind gleich: Wo ist meine Bestellung, kann ich eine Kopie der Rechnung bekommen, wie ist der Stand meiner Anfrage? Ein Portal lässt die Beteiligten das selbst beantworten.</p><h2>Wer braucht was</h2><ul><li>Kunden verfolgen ihre Aufträge, Rechnungen und Serviceeinsätze.</li><li>Partner verwalten ihre eigenen Kunden und Unterpartner und sehen ihre eigenen Preisregeln.</li><li>Lieferanten sehen ihre Bestellungen und Lieferinformationen.</li><li>Außendienstmitarbeiter sehen Aufgaben und Besuche auf dem Smartphone.</li></ul><h2>Warum getrennte Zugänge wichtig sind</h2><p>Ein gemeinsamer Bildschirm mit versteckten Menüs lässt sich schwer absichern. Ein eigenes Portal je Gruppe mit eigener Anmeldeseite macht die Grenze eindeutig: Ein Kunde kommt nie an Daten eines Partners, weil diese Daten schlicht nicht Teil seines Portals sind.</p><h2>Wie Sie beginnen</h2><p>Starten Sie mit der Gruppe, die Ihnen die meisten Fragen schickt, meist den Kunden. Prüfen Sie die Berechtigungen mit einem Testkonto, bevor Sie jemanden einladen. Wie das <a href="[[crm]]">CRM</a> den Zugriff von Kunden und Partnern regelt, können Sie dort nachlesen.</p>',
            'callout_title' => 'Mit einem Testkonto prüfen',
            'callout_text' => 'Melden Sie sich vor der Einladung echter Benutzer mit je einem Testkonto jedes Typs an und gehen Sie durch, was dort sichtbar ist.',
        ],
    ],
];
