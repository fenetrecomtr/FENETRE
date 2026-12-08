<?php

/*
| Startinhalte der Modulprofile: der Seitentext für jedes Modul im Katalog. Preise und Umfang kommen aus dem Katalog;
| hier steht nur die Beschreibung. `CmsModuleProfileSeeder` schreibt sie bei der Erstinstallation, danach wird sie im Panel gepflegt.
*/

return [
    'cta' => [
        'title' => 'Passt dieses Modul zu Ihrem Unternehmen?',
        'text' => 'Beschreiben Sie Ihre Arbeitsweise, dann prüfen wir gemeinsam, wie sich das Modul in Ihre Abläufe einfügt.',
        'primary' => 'Kontakt aufnehmen',
        'secondary' => 'Preise ansehen',
    ],

    'modules' => [
        'production' => [
            'slug' => 'fertigung',
            'headline' => 'Fertigung',
            'tagline' => 'Der gesamte Werkstattablauf, vom Fertigungsauftrag bis zur Qualitätsprüfung.',
            'summary' => 'Fertigungsaufträge, Stücklisten, Arbeitsplätze, Kapazitätsplanung und Qualitätskontrolle. Produktionssteuerung mit Anbindung ans Lager.',
            'seo_title' => 'Fertigungsmodul: Aufträge, Stücklisten, Kapazität',
            'body' => '<p>Das Fertigungsmodul steuert den Werkstattablauf vom Kundenauftrag bis zum fertigen Produkt auf denselben Datensätzen wie das Lager. Welcher Auftrag an welchem Arbeitsplatz, mit welchem Material und in welcher Reihenfolge läuft, ist in einem Plan sichtbar.</p><h2>Was Sie tun können</h2><ul><li>Stücklisten anlegen und den Materialbedarf automatisch berechnen</li><li>Fertigungsaufträge nach Arbeitsplatz und Kapazität einplanen</li><li>Produktion und Qualitätsergebnisse an den Arbeitsplatzbildschirmen erfassen</li></ul><p>Das Modul baut auf der Lagerverwaltung des Kernpakets auf; verbrauchtes Material und gefertigte Ware werden als Lagerbewegungen gebucht.</p>',
            'features' => [
                ['title' => 'Fertigungsaufträge', 'text' => 'Erzeugen Sie Fertigungsaufträge aus Kundenaufträgen und verfolgen Sie Status und Verantwortliche.'],
                ['title' => 'Stücklisten', 'text' => 'Berechnen Sie den Materialbedarf aus der Stückliste und erkennen Sie Engpässe frühzeitig.'],
                ['title' => 'Arbeitsplätze und Kapazität', 'text' => 'Gleichen Sie die Auslastung mit Arbeitsplatzplan und Kapazitätsboard aus.'],
                ['title' => 'Qualitätskontrolle', 'text' => 'Erfassen Sie Prüfergebnisse in den Fertigungsschritten und verfolgen Sie Abweichungen.'],
            ],
        ],
        'service_field' => [
            'slug' => 'service-und-aussendienst',
            'headline' => 'Service und Außendienst',
            'tagline' => 'Von der Serviceanfrage bis zur Montage: alle Einsätze an einem Ort.',
            'summary' => 'Serviceanfragen, Garantieverfolgung, Außendienstbesuche, Montageprotokolle, Ersatzteile und Wissensdatenbank.',
            'seo_title' => 'Servicemodul: Anfragen, Garantie, Montage',
            'body' => '<p>Das Service- und Außendienstmodul führt eine Kundenanfrage zum Team vor Ort und von dort bis zur Rechnung. Garantiestatus, verwendete Ersatzteile und ausgeführte Arbeiten stehen im selben Datensatz.</p><h2>Was Sie tun können</h2><ul><li>Serviceanfragen nach Zuständigkeit und Bearbeitungszeit steuern</li><li>Besuche und Montageaufträge dem Außendienst zuweisen</li><li>Garantiedaten und Ersatzteilverbrauch nachverfolgen</li></ul><p>Das Außendienstteam verfolgt seine Aufgaben im eigenen Portal und per Smartphone. Das Modul nutzt Lager- und Personaldaten.</p>',
            'features' => [
                ['title' => 'Serviceanfragen', 'text' => 'Sammeln Sie Anfragen in einer Warteschlange, weisen Sie sie zu und verfolgen Sie die Bearbeitungszeit.'],
                ['title' => 'Garantieverfolgung', 'text' => 'Der Garantiestatus eines Produkts erscheint automatisch im Servicedatensatz.'],
                ['title' => 'Besuche und Montage', 'text' => 'Weisen Sie dem Team Besuche und Montageaufträge zu und erfassen Sie das Ergebnis vor Ort.'],
                ['title' => 'Ersatzteile und Wissensdatenbank', 'text' => 'Buchen Sie verwendete Teile vom Lager ab und halten Sie Lösungen in einer gemeinsamen Wissensdatenbank fest.'],
            ],
        ],
        'hr' => [
            'slug' => 'personalwesen',
            'headline' => 'Personalwesen',
            'tagline' => 'Alle Personalprozesse, vom Urlaub bis zur Lohnabrechnung.',
            'summary' => 'Urlaub und Überstunden, Zeiterfassung und Schichten, Lohnabrechnung, Spesen, Leistungsbeurteilung, Bewerbungen und Dokumentenverwaltung.',
            'seo_title' => 'Personalmodul: Urlaub, Zeiterfassung, Abrechnung',
            'body' => '<p>Das Personalmodul ergänzt den Personalstamm des Kernpakets um Arbeitszeitmodelle und Vergütungsprozesse. Urlaub, Überstunden und Spesen einer Person stehen auf derselben Personalkarte.</p><h2>Was Sie tun können</h2><ul><li>Urlaubs- und Überstundenanträge mit Freigabeablauf steuern</li><li>Zeiterfassung und Schichtpläne vorbereiten</li><li>Lohnabrechnung und Spesenprozesse festhalten</li></ul><p>Bewerbermanagement, Leistungsbeurteilung und Personaldokumente gehören ebenfalls zum Modul.</p>',
            'features' => [
                ['title' => 'Urlaub und Überstunden', 'text' => 'Lassen Sie Anträge einen Freigabeablauf durchlaufen und verfolgen Sie Salden automatisch.'],
                ['title' => 'Zeiterfassung und Schichten', 'text' => 'Steuern Sie Arbeitszeiten und Schichtpläne von einem Ort aus.'],
                ['title' => 'Abrechnung und Spesen', 'text' => 'Führen Sie Entgeltberechnungen und Personalspesen in dokumentierten Abläufen.'],
                ['title' => 'Bewerbung und Leistung', 'text' => 'Verfolgen Sie Bewerber und Beurteilungszeiträume im selben System.'],
            ],
        ],
        'accounting' => [
            'slug' => 'buchhaltung',
            'headline' => 'Buchhaltung',
            'tagline' => 'Vollständige Buchhaltung mit doppelter Buchführung.',
            'summary' => 'Kontenplan, Buchungsbelege, Saldenliste, Hauptbuch, Jahresabschlussberichte, Periodenabschluss und Abstimmung.',
            'seo_title' => 'Buchhaltungsmodul: Kontenplan und Hauptbuch',
            'body' => '<p>Das Buchhaltungsmodul baut auf den Finanzgrundlagen des Kernpakets ein doppeltes Hauptbuch auf. Bewegungen aus Verkaufs- und Einkaufsbelegen werden in Buchungssätze übernommen.</p><h2>Was Sie tun können</h2><ul><li>Den Kontenplan an Ihr Unternehmen anpassen</li><li>Buchungssätze erfassen sowie Saldenliste und Hauptbuch ausgeben</li><li>Perioden abschließen und Kontenabstimmungen verfolgen</li></ul><p>In eine abgeschlossene Periode kann nichts rückwirkend gebucht werden; Korrekturen erfolgen per Gegenbuchung.</p>',
            'features' => [
                ['title' => 'Kontenplan', 'text' => 'Bauen Sie die Kontenstruktur passend zu Ihrem Unternehmen auf und passen Sie sie an.'],
                ['title' => 'Buchungen und Hauptbuch', 'text' => 'Erfassen Sie Buchungssätze und erhalten Sie Hauptbuch und Saldenliste sofort.'],
                ['title' => 'Finanzberichte', 'text' => 'Erzeugen Sie Berichte wie Bilanz und Gewinn- und Verlustrechnung aus den Buchungen.'],
                ['title' => 'Periodenabschluss und Abstimmung', 'text' => 'Sperren Sie die Periode und prüfen Sie Kontenabstimmungen regelmäßig.'],
            ],
        ],
        'automation' => [
            'slug' => 'automatisierung',
            'headline' => 'Automatisierung',
            'tagline' => 'Wiederkehrende Arbeit unter Regeln stellen.',
            'summary' => 'Wiederkehrende Aufgaben automatisieren mit Regelwerk, Workflows, zeitgesteuerten Aufgaben und Webhooks.',
            'seo_title' => 'Automatisierungsmodul: Regeln, Workflows, Webhooks',
            'body' => '<p>Das Automatisierungsmodul macht aus „wenn dies geschieht, tu das“ Regeln. Ohne Programmierung lösen Sie eine Benachrichtigung, eine Aufgabe oder eine Datensatzänderung aus, sobald die von Ihnen definierten Bedingungen eintreten.</p><h2>Was Sie tun können</h2><ul><li>Bedingte Regeln und mehrstufige Workflows aufbauen</li><li>Aufgaben zu festen Zeiten und Tagen planen</li><li>Ereignisse per Webhook an andere Systeme weitergeben</li></ul><p>Regelvorlagen erleichtern den Einstieg in die gängigsten Szenarien.</p>',
            'features' => [
                ['title' => 'Regelwerk', 'text' => 'Lassen Sie Vorgänge mit Regeln aus Bedingungen und Aktionen selbstständig ablaufen.'],
                ['title' => 'Arbeitsabläufe', 'text' => 'Definieren Sie mehrstufige Prozesse der Reihe nach und mit Freigabepunkten.'],
                ['title' => 'Zeitgesteuerte Aufgaben', 'text' => 'Führen Sie Berichte, Erinnerungen und Prüfungen zu den von Ihnen gewählten Zeiten aus.'],
                ['title' => 'Webhook-Anbindung', 'text' => 'Geben Sie Ereignisse im System sofort an externe Anwendungen weiter.'],
            ],
        ],
        'project' => [
            'slug' => 'projektverwaltung',
            'headline' => 'Projektverwaltung',
            'tagline' => 'Projekte mit Aufgaben, Zeiten und Dateien steuern.',
            'summary' => 'Projekte, Aufgaben, Zeiterfassung, Projektdateien und Gantt-Ansicht in einem Modul.',
            'seo_title' => 'Projektmodul: Aufgaben, Zeiten und Gantt',
            'body' => '<p>Das Projektmodul zerlegt kundenbezogene Arbeit in Aufgaben und hält Zeit, Verantwortliche und Dateien jeder Aufgabe an einem Ort. Die Gantt-Ansicht zeigt den Verlauf des Projekts auf dem Kalender.</p><h2>Was Sie tun können</h2><ul><li>Projekte in Aufgaben und Verantwortlichkeiten gliedern</li><li>Gearbeitete Zeit erfassen und dem Projekt zuordnen</li><li>Projektdateien zusammen mit der zugehörigen Aufgabe ablegen</li></ul><p>Projekte sind mit Kundendatensätzen verknüpft; Sie erreichen sie über die Kundenkarte.</p>',
            'features' => [
                ['title' => 'Projekte und Aufgaben', 'text' => 'Teilen Sie das Projekt in Aufgaben und weisen Sie Verantwortliche und Fristen zu.'],
                ['title' => 'Zeiterfassung', 'text' => 'Buchen Sie gearbeitete Zeit auf die Aufgabe und verfolgen Sie die Projektkosten.'],
                ['title' => 'Projektdateien', 'text' => 'Legen Sie Dokumente und Zeichnungen im jeweiligen Projekt und in der Aufgabe ab.'],
                ['title' => 'Gantt-Ansicht', 'text' => 'Verfolgen Sie Reihenfolge und Abhängigkeiten der Aufgaben im Kalender.'],
            ],
        ],
    ],
];
