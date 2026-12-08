<?php

/*
| Startinhalte der öffentlichen Website: Start-, ERP-, CRM- und Über-uns-Seite, FAQ, Bildunterschriften, Autor und Blog-Taxonomie.
| Wird einmalig bei der Erstinstallation von `CmsContentSeeder` geschrieben; danach wird der Inhalt im Panel gepflegt.
| `[[seite]]`-Marker werden zu Systemseiten-URLs, `:brand` zum Markennamen (aus den Einstellungen).
*/

return [
    'images' => [
        'home_overview' => 'Schematische Darstellung der Dashboard-Ansicht',
        'erp_overview' => 'Schematische Darstellung der ERP-Verkaufsliste und des Dashboards',
        'crm_overview' => 'Schematische Darstellung der CRM-Kundenkarte',
        'portals' => 'Schematische Darstellung der Startseite des Kunden- und Partnerportals',
        'reports' => 'Schematische Darstellung einer Berichts- und Diagrammansicht',
        'erp_sales' => 'Schematische Darstellung der Liste der Verkaufsbelege',
        'erp_stock' => 'Schematische Darstellung der Bestandsbewegungen als Board',
        'crm_activities' => 'Schematische Darstellung des Boards für Aktivitäten und Aufgaben',
        'crm_portals' => 'Schematische Darstellung der Startseite des Partnerportals',
    ],

    'home' => [
        'seo_title' => 'ERP- und CRM-Software: Eine Plattform, selbst gehostet',
        'summary' => 'Vertrieb, Lager, Finanzen und Kundenbeziehungen auf einer Plattform. ERP- und CRM-Software für den eigenen Server, in 5 Sprachen und mehreren Währungen.',
        'hero' => [
            'badge' => 'Selbst gehostetes ERP und CRM',
            'title' => 'Steuern Sie Ihr gesamtes Unternehmen von einer Plattform aus',
            'subtitle' => 'Vertrieb, Lager, Finanzen, Kundenbeziehungen und Partner an einem Ort. Sie installieren die Software auf Ihrem eigenen Server und behalten die Kontrolle über Ihre Daten.',
            'primary' => 'Preise ansehen',
            'secondary' => 'Kontakt aufnehmen',
            'image_alt' => 'Schematische Darstellung der Dashboard-Ansicht',
        ],
        'stats' => [
            'title' => 'Die Plattform in Zahlen',
            'items' => [
                ['value' => '5', 'label' => 'Getrennte Portale'],
                ['value' => '5', 'label' => 'Oberflächensprachen'],
                ['value' => '4', 'label' => 'Währungen'],
            ],
        ],
        'features' => [
            'title' => 'Alles, was Ihr Unternehmen braucht',
            'intro' => 'Der Großteil der täglichen Arbeit läuft auf demselben Kern, sodass Sie keine Daten zwischen einzelnen Werkzeugen verschieben müssen.',
            'items' => [
                ['title' => 'Kunden- und Partnerverwaltung', 'text' => 'Kunden, Partner und Lieferanten stehen in einem gemeinsamen Register; Kontakte, Gespräche und Aufgaben sammeln sich am Datensatz.'],
                ['title' => 'Vom Verkauf bis zur Zahlung', 'text' => 'Angebot, Auftrag, Lieferschein, Rechnung und Zahlung folgen einer Kette; jeder Beleg ist nummeriert und behält seinen Verlauf.'],
                ['title' => 'Lager und Lagerorte', 'text' => 'Lagerorte, Chargen, Inventuren, Umlagerungen und Reservierungen an einem Ort; Lagerbewegungen werden nie gelöscht, Korrekturen sind neue Buchungen.'],
                ['title' => 'Ein Portal für jeden Beteiligten', 'text' => 'Ihre Kunden, Partner, Lieferanten und Ihr Außendienst erhalten jeweils einen eigenen Zugang und sehen nur die eigenen Daten.'],
                ['title' => 'Mehrere Sprachen und Währungen', 'text' => 'Die Oberfläche gibt es auf Türkisch, Englisch, Deutsch, Französisch und Niederländisch; Preise lassen sich in Lira, US-Dollar, Euro und Pfund führen.'],
                ['title' => 'Sicherheit und Nachvollziehbarkeit', 'text' => 'Rollenbasierte Rechte, Zwei-Faktor-Anmeldung und Aktivitätsprotokolle zeigen, wer wann was getan hat.'],
            ],
        ],
        'steps' => [
            'title' => 'So funktioniert es',
            'items' => [
                ['title' => 'Tarif und Module wählen', 'text' => 'Wählen Sie den passenden Tarif und ergänzen Sie Module wie Fertigung, Buchhaltung oder Personalwesen, wann immer Sie sie brauchen.'],
                ['title' => 'Auf dem eigenen Server installieren', 'text' => 'Laden Sie das Paket in Ihren Webspace hoch; der Installationsassistent führt Sie durch Datenbank, Administrator und Sprache.'],
                ['title' => 'Lizenz aktivieren', 'text' => 'Der Lizenzschlüssel wird an Ihre Domain gebunden, und die gekauften Module werden automatisch freigeschaltet.'],
                ['title' => 'Arbeiten und aktuell bleiben', 'text' => 'Neue Versionen installieren Sie im Admin-Bereich mit einem Klick; vorher wird eine Sicherung erstellt, und bei Problemen wird das Update zurückgenommen.'],
            ],
        ],
        'split_a' => [
            'title' => 'Ein eigener Zugang für jeden Beteiligten',
            'text' => 'Administratoren, Partner, Kunden, Lieferanten und Außendienst arbeiten auf derselben Codebasis, sehen aber nie die Daten der anderen. Jedes Portal hat seine eigene Anmeldeseite und sein eigenes Erscheinungsbild.',
            'bullets' => [
                'Partner verwalten ihre eigenen Kunden und Unterpartner',
                'Kunden verfolgen Aufträge, Rechnungen und Serviceeinsätze',
                'Außendienstteams steuern Aufgaben und Besuche per Smartphone',
            ],
            'cta' => 'CRM entdecken',
        ],
        'split_b' => [
            'title' => 'Berichte und sofortige Suche',
            'text' => 'Das Dashboard zeigt den Stand des Geschäfts auf einen Blick. Wenn Sie ins Detail gehen wollen, übernehmen Filter, Export und die globale Suche.',
            'bullets' => [
                'Mehrfachfilter und gespeicherte Filter in jeder Liste',
                'Aufwendige Berichte werden im Hintergrund erstellt',
                'Sofortsuche über alle Datensätze mit Strg+K oder Cmd+K',
            ],
            'cta' => 'ERP entdecken',
        ],
        'gallery' => ['title' => 'Einblicke in die Plattform'],
        'modules' => [
            'title' => 'Module, die mit Ihrem Bedarf wachsen',
            'intro' => 'Die Kernfunktionen sind in jeder Lizenz enthalten. Bereiche wie Fertigung, Buchhaltung oder Personalwesen schalten Sie mit separaten Modulen frei; die Daten eines Moduls werden beim Abschalten nicht gelöscht.',
        ],
        'posts' => ['title' => 'Neues aus dem Blog'],
        'faq' => [
            'title' => 'Häufig gestellte Fragen',
            'intro' => 'Die Fragen, die uns zu Installation, Lizenz und täglicher Nutzung am häufigsten gestellt werden.',
        ],
        'cta' => [
            'title' => 'Bereit für einen Test auf Ihrem eigenen Server?',
            'text' => 'Schildern Sie uns Ihren Bedarf, dann legen wir gemeinsam den passenden Tarif und die Installationsschritte fest.',
            'primary' => 'Kontakt aufnehmen',
            'secondary' => 'Preise ansehen',
        ],
    ],

    'erp' => [
        'seo_title' => 'ERP-Software: Vertrieb, Lager und Finanzen vereint',
        'summary' => 'Angebote, Aufträge, Rechnungen, Lager und Finanzgrundlagen in einem ERP. Nummerierte Belege, unveränderliche Buchungen, Daten auf Ihrem eigenen Server.',
        'hero' => [
            'badge' => 'ERP',
            'title' => 'Das Rückgrat: Vertrieb, Lager und Finanzen',
            'subtitle' => 'Ihre Belege bleiben geordnet, Ihre Buchungen unverändert und Ihre Daten auf Ihrem eigenen Server. Führen Sie das Tagesgeschäft von einem Bildschirm aus.',
            'primary' => 'Preise ansehen',
            'secondary' => 'Kontakt aufnehmen',
        ],
        'intro' => [
            'eyebrow' => 'Warum dieses ERP?',
            'title' => 'Geordnete Belege, unveränderliche Buchungen',
            'text' => 'Jeder Beleg durchläuft definierte Schritte vom Entwurf bis zur Verbuchung. Ein verbuchter Beleg wird nie bearbeitet; Korrekturen erfolgen durch Stornierung und Gegenbuchung, sodass sich der Verlauf jederzeit prüfen lässt.',
        ],
        'features' => [
            'title' => 'Was das ERP abdeckt',
            'intro' => 'Diese Bereiche gehören zum Kernpaket; weitere Module bauen darauf auf.',
            'items' => [
                ['title' => 'Verkaufsbelege', 'text' => 'Angebote, Aufträge, Lieferscheine, Rechnungen und Retouren, mit Freigabeabläufen und lückenlosen Belegnummern.'],
                ['title' => 'Einkauf', 'text' => 'Lieferantenbestellungen, Wareneingang und Einkaufsretouren laufen gemeinsam mit dem Lager.'],
                ['title' => 'Lager und Lagerorte', 'text' => 'Mehrere Lager, Chargen- und Einheitenverwaltung, Inventur, Umlagerung und Reservierung.'],
                ['title' => 'Produktkatalog', 'text' => 'Produkte, Varianten und Maßeinheiten in einem Katalog; Preisregeln können je Partner abweichen.'],
                ['title' => 'Finanzgrundlagen', 'text' => 'Kassen- und Bankbewegungen, Umsatzsteuer und Debitorenkonten; Salden werden stets aus den Bewegungen berechnet.'],
                ['title' => 'Berichte', 'text' => 'Fertige Berichte, Filter und Exporte; aufwendige Berichte entstehen im Hintergrund.'],
                ['title' => 'Freigaben und Benachrichtigungen', 'text' => 'Offene Freigaben erreichen die zuständige Person; Benachrichtigungen kommen in der Anwendung und per E-Mail an.'],
                ['title' => 'Sofortsuche', 'text' => 'Finden Sie Kunden, Belege und Produkte in einem Feld mit Strg+K oder Cmd+K.'],
            ],
        ],
        'split_a' => [
            'title' => 'Eine Kette vom Angebot bis zur Zahlung',
            'text' => 'Verkaufsbelege entstehen auseinander: Aus dem Angebot wird ein Auftrag, daraus ein Lieferschein, daraus eine Rechnung. Dieselben Angaben tippen Sie nie zweimal.',
            'bullets' => [
                'Eigener Nummernkreis für jeden Belegtyp',
                'Freigabepflichtige Belege gehen an die berechtigte Person',
                'Ein verbuchter Beleg bleibt unverändert, die Stornierung erfolgt per Gegenbuchung',
                'Zahlungserinnerungen und Zahlungslinks',
            ],
            'cta' => 'Preise ansehen',
        ],
        'split_b' => [
            'title' => 'Lagerbewegungen sind stets nachvollziehbar',
            'text' => 'Der Bestand ist keine Zahl in einer Spalte, sondern die Summe der Bewegungen. Deshalb lässt sich für jede Einheit zeigen, woher sie kam und wohin sie ging.',
            'bullets' => [
                'Nachverfolgung nach Lager, Charge und Seriennummer',
                'Inventurdifferenzen werden mit einer eigenen Bewegung korrigiert',
                'Umlagerungen zwischen Lagern und Reservierungen',
                'Warnungen bei Mindestbestand',
            ],
            'cta' => 'Module ansehen',
        ],
        'steps' => [
            'title' => 'Die Verkaufskette',
            'items' => [
                ['title' => 'Angebot', 'text' => 'Das Angebot für den Kunden entsteht mit Preis, Zahlungsziel und Gültigkeitsdauer.'],
                ['title' => 'Auftrag', 'text' => 'Ein freigegebenes Angebot wird mit einem Klick zum Auftrag; der Bestand wird reserviert.'],
                ['title' => 'Lieferschein', 'text' => 'Der Versand wird mit einem Lieferschein erfasst und mindert den Bestand.'],
                ['title' => 'Rechnung', 'text' => 'Aus dem Lieferschein entsteht die Rechnung; Steuer und Währung werden im Beleg festgehalten.'],
                ['title' => 'Zahlung', 'text' => 'Der Zahlungseingang wird der Rechnung zugeordnet; der Kundensaldo ergibt sich aus den Bewegungen.'],
            ],
        ],
        'gallery' => ['title' => 'Beispiele aus den ERP-Ansichten'],
        'callout' => [
            'title' => 'Läuft auf Ihrem eigenen Server',
            'body' => 'Das ERP wird in Ihrem Webspace installiert, und Ihre Daten bleiben bei Ihnen. Der Lizenzschlüssel kommuniziert nur zur Aktivierung und für Updates mit dem Lizenzserver; ist der Server nicht erreichbar, arbeitet die Software für begrenzte Zeit mit der letzten Prüfung weiter.',
        ],
        'cta' => [
            'title' => 'Prüfen Sie das ERP an Ihren eigenen Abläufen',
            'text' => 'Beschreiben Sie, wie Sie arbeiten, dann sehen wir gemeinsam, welcher Tarif und welche Module passen.',
            'primary' => 'Kontakt aufnehmen',
            'secondary' => 'Preise ansehen',
        ],
    ],

    'crm' => [
        'seo_title' => 'CRM-Software: Kunden, Partner und Support',
        'summary' => 'Kundenkarte, Gesprächsverlauf, Aufgaben, Partnerportal und Support-Tickets in einem CRM. Es arbeitet mit denselben Datensätzen wie Vertrieb und Finanzen.',
        'hero' => [
            'badge' => 'CRM',
            'title' => 'Jeden Kunden in einem Datensatz kennen',
            'subtitle' => 'Wer hat wann was besprochen, welches Angebot ist offen, welche Zahlung steht aus? Die Antworten stehen auf der Kundenkarte, im selben Datensatz wie Vertrieb und Finanzen.',
            'primary' => 'Preise ansehen',
            'secondary' => 'Kontakt aufnehmen',
        ],
        'intro' => [
            'eyebrow' => 'Eine Quelle',
            'title' => 'CRM und ERP nutzen denselben Kunden',
            'text' => 'Kundendaten werden einmal erfasst. Wer ein Angebot erstellt, eine Rechnung schreibt oder ein Support-Ticket bearbeitet, sieht denselben aktuellen Datensatz.',
        ],
        'features' => [
            'title' => 'Was das CRM abdeckt',
            'intro' => 'Die Werkzeuge für die tägliche Kundenbeziehung gehören zum Kernpaket.',
            'items' => [
                ['title' => 'Kundenkarte', 'text' => 'Saldo, offene Belege, Gespräche und Notizen sammeln sich auf einer Karte.'],
                ['title' => 'Kontakte und Adressen', 'text' => 'Ein Kunde kann mehrere Ansprechpartner, Adressen und Kommunikationskanäle haben.'],
                ['title' => 'Aktivitäten und Aufgaben', 'text' => 'Erfassen Sie Gespräche, Anrufe und Besuche und weisen Sie Nachfassaktionen als Aufgaben den Zuständigen zu.'],
                ['title' => 'Partnerverwaltung', 'text' => 'Partner und Unterpartner verwalten ihre eigenen Kunden in einem separaten Portal.'],
                ['title' => 'Support-Tickets', 'text' => 'Sammeln Sie Kundenanfragen in Warteschlangen, weisen Sie sie zu und verfolgen Sie die Bearbeitungszeiten.'],
                ['title' => 'Kommunikationswerkzeuge', 'text' => 'E-Mail- und SMS-Versand, Vorlagen und Kampagnen werden direkt am Kundendatensatz gesteuert.'],
            ],
        ],
        'split_a' => [
            'title' => 'Vom Gespräch zur Aufgabe: Nichts geht verloren',
            'text' => 'Jede Interaktion wird auf der Kundenkarte festgehalten. Was nachverfolgt werden muss, wird als Aufgabe zugewiesen und erscheint in der Liste der zuständigen Person.',
            'bullets' => [
                'Aktivitätsverlauf als Zeitleiste',
                'Aufgaben und Kalender an einem Ort',
                'Warnung vor doppelten Kunden bei der Erfassung',
                'Zuständige Person für jeden Kunden',
            ],
            'cta' => 'ERP entdecken',
        ],
        'split_b' => [
            'title' => 'Kunden- und Partnerportale',
            'text' => 'Ihre Kunden sehen Aufträge, Rechnungen und Serviceeinsätze in ihrem eigenen Zugang. Partner verwalten ihre eigenen Kunden und Unterpartner.',
            'bullets' => [
                'Anmeldung mit Telefonnummer oder E-Mail-Adresse',
                'Jedes Portal mit eigenem Erscheinungsbild und eigener Anmeldeseite',
                'Kein Zugriff auf die Daten eines anderen Portals',
                'Partnerspezifische Preis- und Rabattregeln',
            ],
            'cta' => 'Module ansehen',
        ],
        'gallery' => ['title' => 'Beispiele aus den CRM-Ansichten'],
        'callout' => [
            'title' => 'Von der Aufmaßanfrage zum Auftrag',
            'body' => 'Mit dem Modul Aufmaßanfragen nimmt ein Partner das Aufmaß vor Ort und erfasst die Anfrage; sie wird zum Angebotsentwurf und nach der Freigabe zum Auftrag.',
        ],
        'cta' => [
            'title' => 'Bringen Sie Ordnung in Ihre Kundenbeziehungen',
            'text' => 'Erzählen Sie uns von Ihrer bisherigen Kundenliste und Arbeitsweise, dann planen wir den Umstieg gemeinsam.',
            'primary' => 'Kontakt aufnehmen',
            'secondary' => 'Preise ansehen',
        ],
    ],

    'about' => [
        'seo_title' => 'Über uns: ERP und CRM auf Ihrem eigenen Server',
        'summary' => 'Wir entwickeln lizenzierte ERP- und CRM-Software für Ihren eigenen Server, mit regelmäßigen Updates. Lernen Sie unsere Grundsätze und unseren Ansatz kennen.',
        'story' => [
            'body' => '<p>:brand ist eine ERP- und CRM-Software, mit der Unternehmen Vertrieb, Lager, Finanzen und Kundenbeziehungen an einem Ort steuern. Wir bieten das Produkt nicht als Cloud-Abonnement an, sondern als lizenzierte Anwendung, die Sie auf Ihrem eigenen Server installieren.</p><h2>Warum der eigene Server?</h2><p>Für viele Unternehmen sind Kunden- und Finanzdaten das wertvollste Gut. Installieren Sie die Software in Ihrem eigenen Webspace, bestimmen Sie, wo die Daten liegen, wer darauf zugreifen kann und wann sie gesichert werden. Der Lizenzserver wird nur zur Prüfung des Schlüssels und zur Auslieferung von Updates eingebunden.</p><h2>Wie wir arbeiten</h2><p>Wir haben das Produkt als Kern mit separat lizenzierten Modulen entworfen. Sie beginnen klein und ergänzen Bereiche wie Fertigung, Buchhaltung oder Personalwesen, sobald der Bedarf wächst. Die Oberfläche erscheint in fünf Sprachen; jede Übersetzung wird für Muttersprachler geschrieben und geprüft.</p><p>Preise, Umfang und Installationsschritte legen wir auf der <a href="[[pricing]]">Preisseite</a> offen. Bei Fragen können Sie uns gern <a href="[[contact]]">schreiben</a>.</p>',
        ],
        'principles' => [
            'title' => 'Unsere Grundsätze',
            'items' => [
                ['title' => 'Ihre Daten gehören Ihnen', 'text' => 'Ihre Daten bleiben auf Ihrem Server; Export und Datensicherung liegen in Ihrer Hand.'],
                ['title' => 'Natürliche Texte in jeder Sprache', 'text' => 'Türkische, englische, deutsche, französische und niederländische Texte sind so geschrieben, dass sie nicht nach Übersetzung klingen.'],
                ['title' => 'Transparente Lizenzierung', 'text' => 'Welche Module eine Lizenz enthält und wofür Sie zahlen, ist von Anfang an klar.'],
                ['title' => 'Sichere Updates', 'text' => 'Vor jedem Update wird eine Sicherung erstellt, und bei fehlgeschlagener Prüfung wird die vorherige Version wiederhergestellt.'],
            ],
        ],
        'cta' => [
            'title' => 'Lassen Sie uns zusammenarbeiten',
            'text' => 'Teilen Sie uns Ihre Abläufe und Erwartungen mit, dann legen wir gemeinsam die passende Einrichtung fest.',
            'primary' => 'Kontakt aufnehmen',
            'secondary' => 'Preise ansehen',
        ],
    ],

    'faq' => [
        'group_name' => 'Allgemeine Fragen',
        'items' => [
            [
                'question' => 'Wie wird die Software installiert?',
                'answer' => '<p>Sie laden das Paket in Ihren Webspace hoch und öffnen den Installationsassistenten im Browser. Der Assistent prüft die Systemvoraussetzungen und fragt Datenbank, Administratorkonto und Sprache Schritt für Schritt ab. Kenntnisse der Kommandozeile sind nicht nötig.</p>',
            ],
            [
                'question' => 'Wo werden meine Daten gespeichert?',
                'answer' => '<p>Die Daten liegen in der Datenbank und im Dateibereich Ihres eigenen Servers. Mit dem Lizenzserver werden nur Lizenzschlüssel, Domainname und Versionsangaben ausgetauscht.</p>',
            ],
            [
                'question' => 'Wie funktioniert die Lizenzierung?',
                'answer' => '<p>Der Lizenzschlüssel wird bei der ersten Aktivierung an Ihre Domain gebunden. Die Software prüft die Lizenz regelmäßig und speichert das Ergebnis; ist der Lizenzserver vorübergehend nicht erreichbar, arbeitet sie mit der letzten Prüfung weiter.</p>',
            ],
            [
                'question' => 'Wie werden Updates durchgeführt?',
                'answer' => '<p>Die Update-Seite im Admin-Bereich zeigt die neue Version an. Der mit einem Klick gestartete Vorgang erstellt zuerst eine Sicherung, prüft das signierte Paket, aktualisiert Dateien und Datenbank und führt eine Systemprüfung durch. Schlägt sie fehl, wird die vorherige Version wiederhergestellt.</p>',
            ],
            [
                'question' => 'Kann ich Module später hinzufügen?',
                'answer' => '<p>Ja. Die Kernfunktionen sind in jeder Lizenz enthalten; Module wie Fertigung, Buchhaltung oder Personalwesen werden separat lizenziert und lassen sich jederzeit ergänzen. Beim Abschalten eines Moduls werden seine Daten nicht gelöscht, und beim erneuten Einschalten geht es dort weiter, wo Sie aufgehört haben.</p>',
            ],
            [
                'question' => 'Welche Sprachen und Währungen werden unterstützt?',
                'answer' => '<p>Die Oberfläche steht auf Türkisch, Englisch, Deutsch, Französisch und Niederländisch zur Verfügung; jeder Benutzer wählt seine Sprache im Profil. Belege lassen sich in Lira, US-Dollar, Euro und Pfund ausstellen.</p>',
            ],
            [
                'question' => 'Können sich meine Kunden und Partner anmelden?',
                'answer' => '<p>Ja. Es gibt getrennte Portale für Kunden, Partner, Lieferanten und Außendienst. Jedes Portal hat eine eigene Anmeldeseite, und Benutzer sehen nur ihre eigenen Daten.</p>',
            ],
            [
                'question' => 'Kann ich die Software auf Smartphone und Tablet nutzen?',
                'answer' => '<p>Ja. Die Anwendung läuft im Browser und lässt sich wie eine App auf Smartphone, Tablet oder Computer installieren. Eine separate App aus dem Store ist nicht nötig.</p>',
            ],
            [
                'question' => 'Lassen sich Rechnungen und andere Belege löschen?',
                'answer' => '<p>Verbuchte Finanzbelege werden weder gelöscht noch geändert. Zur Korrektur eines Fehlers wird der Beleg storniert und eine Gegenbuchung erzeugt, sodass der Verlauf prüfbar bleibt.</p>',
            ],
            [
                'question' => 'Wie erhalte ich technischen Support?',
                'answer' => '<p>Sie können in Ihrem Kundenbereich ein Support-Ticket eröffnen oder uns über die <a href="[[contact]]">Kontaktseite</a> schreiben. Tickets werden in einer Warteschlange verfolgt, und wir antworten per E-Mail.</p>',
            ],
        ],
    ],

    'screens' => [
        'erp_dashboard' => ['caption' => 'Dashboard mit Überblick über Vertrieb und Lager', 'alt' => 'Schematische Darstellung eines Dashboards aus Karten und Diagrammen'],
        'erp_sales' => ['caption' => 'Liste der Verkaufsbelege mit Status und Summen', 'alt' => 'Schematische Darstellung einer zeilenweisen Belegliste'],
        'erp_stock' => ['caption' => 'Board für Lagerbewegungen und Lagerstatus', 'alt' => 'Schematische Darstellung eines in Spalten geteilten Lagerboards'],
        'crm_customers' => ['caption' => 'Kundenkarte mit Saldo und Gesprächen auf einen Blick', 'alt' => 'Schematische Darstellung der Kundenkarte'],
        'crm_activities' => ['caption' => 'Board für Aktivitäten und Aufgaben', 'alt' => 'Schematische Darstellung eines in Spalten geteilten Aufgabenboards'],
        'general_overview' => ['caption' => 'Dashboard mit Überblick über die tägliche Arbeit', 'alt' => 'Schematische Darstellung der Dashboard-Ansicht'],
        'general_portals' => ['caption' => 'Startseite des Kunden- und Partnerportals', 'alt' => 'Schematische Darstellung einer Portal-Startseite'],
        'general_reports' => ['caption' => 'Berichtsansicht mit Diagrammen', 'alt' => 'Schematische Darstellung einer Berichtsansicht aus Diagrammen und Balken'],
    ],

    'author' => [
        'job_title' => 'Produkt- und Entwicklungsteam',
        'bio' => 'Das Team hinter dem Produkt schreibt über seine Erfahrungen mit ERP- und CRM-Anwendungen, Lizenzierung und Update-Prozessen.',
    ],

    'categories' => [
        'erp_crm' => ['name' => 'ERP und CRM', 'slug' => 'erp-und-crm', 'description' => 'Beiträge dazu, wie ERP- und CRM-Software ausgewählt, installiert und genutzt wird.'],
        'licensing' => ['name' => 'Lizenzierung und Updates', 'slug' => 'lizenzierung-und-updates', 'description' => 'Lizenzen, Domainbindung und sichere Updates für Software auf dem eigenen Server.'],
        'tips' => ['name' => 'Tipps', 'slug' => 'tipps', 'description' => 'Praktische Hinweise und Checklisten, die den Arbeitsalltag erleichtern.'],
    ],

    'tags' => [
        'erp' => ['name' => 'ERP', 'slug' => 'erp'],
        'crm' => ['name' => 'CRM', 'slug' => 'crm'],
        'licensing' => ['name' => 'Lizenzierung', 'slug' => 'lizenzierung'],
        'updates' => ['name' => 'Aktualisierungen', 'slug' => 'aktualisierungen'],
        'currency' => ['name' => 'Währung', 'slug' => 'waehrung'],
        'portals' => ['name' => 'Portale', 'slug' => 'portale'],
        'migration' => ['name' => 'Umstieg', 'slug' => 'umstieg'],
    ],
];
