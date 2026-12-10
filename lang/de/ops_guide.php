<?php

/*
| Einrichtungsanleitung für Betreiber: Die Seite im Admin-Panel, die Ausgabe von `php artisan ops:guide` und die Kopie unter blueprints nutzen diese Texte.
| Hier stehen keine geheimen Werte, nur Schlüsselnamen, Befehle und Schritte.
*/

return [
    'navigation' => 'Einrichtungsanleitung',
    'title' => 'Einrichtungsanleitung für Betreiber',
    'description' => 'Umgebungsschlüssel, Anbieter-URLs, Prüfbefehle, Prozessverwaltung, Backups, Schlüsselverwaltung und die abschließende Checkliste für eine Produktivinstallation.',
    'page' => [
        'command_hint' => 'Derselbe Inhalt im Terminal: :command',
    ],
    'command' => [
        'invalid_locale' => 'Nicht unterstützte Sprache: :locale',
        'invalid_format' => 'Nicht unterstütztes Format: :format (verwenden Sie markdown oder text)',
        'written' => 'Anleitung geschrieben: :path',
        'unwritable' => 'Die Anleitungsdatei konnte nicht geschrieben werden: :path',
    ],

    'sections' => [
        'requirements' => ['title' => 'Voraussetzungen', 'intro' => 'Was auf dem Server bereitstehen muss, bevor Sie beginnen.'],
        'environment' => ['title' => 'Umgebungsschlüssel', 'intro' => 'Schlüssel, die in der .env-Datei auf dem Server auszufüllen sind. Die Werte bleiben ausschließlich auf dem Server; diese Anleitung enthält keine.'],
        'webhooks' => ['title' => 'Anbieter-URLs', 'intro' => 'Callback-URLs, die Sie in den Verwaltungsoberflächen der Zahlungs-, E-Mail- und SMS-Anbieter hinterlegen.'],
        'verification' => ['title' => 'Prüfbefehle', 'intro' => 'Führen Sie sie nach dem Eintragen der Schlüssel der Reihe nach aus; keiner gibt einen Wert aus.'],
        'processes' => ['title' => 'Prozesse, Scheduler und Webserver', 'intro' => 'Queue-Worker, Scheduler und der Echtzeitkanal laufen unter Supervisor; die Vorlagen liegen im Verzeichnis deploy des Repositorys.'],
        'backups' => ['title' => 'Backups', 'intro' => 'Das nächtliche Backup erstellt der Scheduler; die Wiederherstellungsprüfung läuft wöchentlich.'],
        'keys' => ['title' => 'Schlüsselverwaltung', 'intro' => 'Erzeugen, Aufbewahren und Rotieren des Anwendungsschlüssels, der Lizenzsignaturschlüssel und des Backup-Verschlüsselungsschlüssels.'],
        'security' => ['title' => 'Sicherheitsheader und Discovery-Dateien', 'intro' => 'Entscheidungen zu Content Security Policy, security.txt, ads.txt und der Android-Verifizierungsdatei.'],
        'checklist' => ['title' => 'Checkliste vor dem Livegang', 'intro' => 'Öffnen Sie die Website erst für die Öffentlichkeit, wenn alle Punkte erledigt sind.'],
    ],

    'requirements' => [
        'extensions' => 'Erforderliche PHP-Erweiterungen: :list.',
        'steps' => [
            'PHP 8.5, MySQL 8.4 (mindestens 8.0.16), Nginx mit PHP-FPM, Supervisor, Node.js und Chromium (für Rechnungs-PDFs) müssen installiert sein.',
            'Halten Sie genau einen Domainnamen und ein gültiges HTTPS-Zertifikat bereit; die Anwendung läuft aus Release-Verzeichnissen (releases, shared, current).',
            'Kein geheimer Wert wird in das Repository, in ein Paket oder in diese Anleitung geschrieben; Geheimnisse stehen nur in der .env-Datei auf dem Server (Modus 0640).',
            'Kopieren Sie bei der Erstinstallation die Vorlage deploy/env.production.example als .env und füllen Sie die folgenden Gruppen aus.',
        ],
    ],

    'env' => [
        'app' => ['title' => 'Anwendung', 'note' => 'Identität und Adresse. APP_KEY wird einmal erzeugt. TRUSTED_PROXIES ist hinter Nginx Pflicht; ein Platzhalter, der jedem Proxy vertraut, wird abgelehnt. TRUSTED_HOST_ALIASES nennt die Hostnamen (durch Komma getrennt), die neben APP_URL und der Websiteadresse akzeptiert werden; Subdomains gelten nicht automatisch als vertrauenswürdig.'],
        'database' => ['title' => 'Datenbank', 'note' => 'Eine MySQL-Datenbank und ein Benutzer, die ausschließlich zu dieser Anwendung gehören. Der Name einer Testdatenbank wird in der Produktion abgelehnt.'],
        'mail' => ['title' => 'E-Mail (SMTP)', 'note' => 'Ausgehende E-Mails. Der Log-Treiber wird in der Produktion abgelehnt. Die Zugangsdaten lassen sich auch verschlüsselt im Panel eintragen.'],
        'imap' => ['title' => 'Bounce-Postfach (IMAP)', 'note' => 'Das Postfach, das Bounce- und Beschwerdenachrichten liest. Sind Host und Benutzer leer, gilt das Postfach als deaktiviert.'],
        'sms' => ['title' => 'SMS (NetGSM und Twilio)', 'note' => 'Türkische Nummern laufen über NetGSM. Für Nummern im Ausland gilt SMS_INTERNATIONAL_DRIVER. In der Produktion muss SMS_DRIVER auf auto stehen.'],
        'iyzico' => ['title' => 'iyzico', 'note' => 'Zahlungen in türkischen Lira. Setzen Sie beim Livegang IYZICO_BASE_URL auf die Live-Adresse. IYZICO_SERVER_IP ist die beim Anbieter hinterlegte ausgehende Serveradresse.'],
        'stripe' => ['title' => 'Stripe und Live-Modus', 'note' => 'Zahlungen in Euro und Dollar. Schalten Sie BILLING_LIVE_MODE erst ein, nachdem die Live-Schlüssel eingetragen sind; billing:check-config schlägt fehl, wenn Schlüsseltyp und Modus nicht zusammenpassen.'],
        'reverb' => ['title' => 'Echtzeitkanal (Reverb)', 'note' => 'Panel-Benachrichtigungen und das Live-Board. Browser verbinden sich über Nginx mit REVERB_HOST und REVERB_PORT; der Reverb-Prozess lauscht lokal auf den REVERB_SERVER_*-Werten.'],
        'meilisearch' => ['title' => 'Suche (Meilisearch)', 'note' => 'In der Produktion muss SCOUT_DRIVER auf meilisearch stehen. Der Schlüssel bleibt nur auf dem Server; für die Entwicklung genügt der Datenbanktreiber.'],
        'turnstile' => ['title' => 'Bot-Prüfung (Turnstile)', 'note' => 'Wird in Formularen und auf Bezahlseiten verwendet. Die Ursprünge müssen der Content Security Policy hinzugefügt werden (siehe Gruppe CSP).'],
        'pdf' => ['title' => 'PDF-Erzeugung (Chromium)', 'note' => 'Rechnungs-PDFs werden mit Chromium erzeugt. Geben Sie die Pfade hier an, wenn die Programme nicht im PATH liegen. Container ohne Root-Benutzer benötigen möglicherweise LARAVEL_PDF_NO_SANDBOX.'],
        'secrets' => ['title' => 'Backup- und Lizenzschlüssel', 'note' => 'Der Backup-Verschlüsselungsschlüssel und das Verzeichnis der Lizenzsignaturschlüssel. Alle liegen außerhalb des Release-Verzeichnisses und sind nur für den Dienstbenutzer lesbar.'],
        'csp' => ['title' => 'Content Security Policy', 'note' => 'Panel und öffentliche Website haben getrennte Modi: enforce, report-only oder off. Zusätzliche Ursprünge werden durch Kommas getrennt. Die Ursprünge eines konfigurierten Turnstile und des aktiven Zahlungsanbieters werden automatisch ergänzt.'],
    ],

    'webhooks' => [
        'note' => 'Die URLs werden aus der Stamm-URL dieser Installation gebildet. Die Signaturprüfung ist an jedem Endpunkt Pflicht; tragen Sie gemeinsame Geheimnisse im Anbieter-Dashboard und in der .env-Datei identisch ein.',
        'iyzico' => 'iyzico-Zahlungsbenachrichtigung',
        'stripe' => 'Stripe-Ereignisbenachrichtigung (Signaturgeheimnis STRIPE_WEBHOOK_SECRET)',
        'mailgun' => 'Mailgun-Zustell- und Bounce-Ereignisse (COMMS_HOOK_MAILGUN_SIGNING_KEY)',
        'postmark' => 'Postmark-Zustell- und Bounce-Ereignisse (COMMS_HOOK_POSTMARK_TOKEN)',
        'twilio' => 'Twilio-SMS-Zustellbericht (NetGSM-Berichte holt der Scheduler ab, eine URL ist nicht nötig)',
        'support_inbound' => 'Support-Posteingang: vom Mailanbieter weitergeleitete Nachrichten (die Postfach-ID steht im Panel)',
        'csp_report' => 'Verstoßberichte der Browser zur Content Security Policy (Ihr eigener Server; nichts zu hinterlegen)',
    ],

    'blocks' => [
        'verification' => 'Empfohlene Reihenfolge:',
        'processes' => 'Vorlagen im Repository (Platzhalter für Ihren Server ausfüllen):',
        'backups' => 'Befehle:',
        'keys' => 'Befehle:',
    ],
    'commands' => [
        'env_check' => 'Prüft die produktive .env-Datei (Pflichtschlüssel, Berechtigungen, Ports, Erweiterungen)',
        'billing_check' => 'Prüft die Schlüssel der Zahlungsanbieter, den Live- bzw. Testmodus, die AGB- und Datenschutzseiten in allen fünf Sprachen und den Weiterleitungsursprung',
        'health' => 'Führt die Gesundheitsprüfungen für Datenbank, Queue, Scheduler, Datenträger und mehr aus',
        'license_keys' => 'Prüft, ob die Lizenzsignaturschlüssel vorhanden und entschlüsselbar sind',
        'backup_verify' => 'Spielt das neueste Backup in eine leere Prüfdatenbank ein und kontrolliert die Zahlen',
        'lang_check' => 'Prüft, ob die Übersetzungsdateien aller fünf Sprachen vollständig und konsistent sind',
        'security_txt' => 'Füllt den security.txt-Kontakt aus der Support-E-Mail und veröffentlicht die Datei (schreibt nur leere Felder)',
    ],
    'files' => [
        'supervisor' => 'Queue-Worker (Haupt-, Überwachungs- und Langläufer-Queue) und Reverb-Prozess',
        'cron' => 'Scheduler: schedule:run jede Minute',
        'nginx' => 'Webserver: HTTPS, Header, statische Dateien, Reverb-Proxy',
        'php_fpm' => 'PHP-FPM-Pool',
        'php_ini' => 'PHP-Einstellungen für die Produktion',
        'env' => 'Vorlage für die Produktionsumgebung',
        'deploy' => 'Deploy-Skript ohne Ausfallzeit',
        'rollback' => 'Rückkehr zum vorherigen Release',
        'keys_setup' => 'Skript, das die Lizenzsignaturschlüssel im dauerhaften Verzeichnis einrichtet',
    ],
    'backup_commands' => [
        'backup' => 'Erstellt ein Datenbank- und Dateibackup (der Scheduler startet es nachts gegen 02:10 Uhr)',
        'prune' => 'Listet alte Backups gemäß der Aufbewahrungsrichtlinie auf (zum Löschen den Schalter entfernen)',
        'verify' => 'Spielt ein Backup in die Prüfdatenbank ein und kontrolliert es (wöchentlich geplant)',
        'restore' => 'Stellt ein Backup in einer Zieldatenbank wieder her; für die Live-Datenbank sind zusätzliche Bestätigungsschalter nötig',
    ],
    'key_commands' => [
        'generate' => 'Erzeugt ein neues Lizenzsignatur-Schlüsselpaar',
        'status' => 'Listet aktive und ausgemusterte Schlüssel auf',
        'rotate' => 'Wechselt zu einem neuen Schlüssel; der alte bleibt während des Übergangs gültig',
        'retire' => 'Mustert den angegebenen Schlüssel aus',
        'reencrypt' => 'Verschlüsselt nach einer APP_KEY-Rotation alle verschlüsselten Daten neu (zuerst als Testlauf)',
    ],

    'processes_notes' => [
        'heading' => 'Hinweise zu Prozessen',
        'steps' => [
            'Der Haupt-Worker arbeitet die Queues critical, messages, webhooks, default und low in dieser Reihenfolge ab; Überwachung und lange Jobs haben eigene Worker.',
            'Der Scheduler braucht nur eine einzige Cron-Zeile; ops:health läuft jede Minute und belegt zugleich, dass der Scheduler lebt.',
            'Starten Sie die Worker nach jedem Deploy neu, sonst laufen sie mit altem Code weiter.',
            'HSTS hat in Nginx eine einzige Quelle; der von der Anwendung gesendete HSTS-Header wird ausgeblendet.',
        ],
    ],
    'backups_notes' => [
        'heading' => 'Hinweise zu Backups',
        'steps' => [
            'BACKUP_ENCRYPTION_KEY ist in der Produktion Pflicht und wird zusätzlich an einem getrennten sicheren Ort aufbewahrt; bei Verlust lassen sich verschlüsselte Backups nicht öffnen.',
            'BACKUP_DIRECTORY liegt außerhalb des Anwendungsverzeichnisses und ist nur für den Dienstbenutzer erreichbar.',
            'Vertrauen Sie einem Backup erst, wenn seine Wiederherstellungsprüfung bestanden ist; verfolgen Sie das Ergebnis im Panel auf der Seite Systemzustand.',
        ],
    ],
    'keys_notes' => [
        'heading' => 'Hinweise zu Schlüsseln',
        'steps' => [
            'Beim Rotieren von APP_KEY wird der alte Wert zu APP_PREVIOUS_KEYS hinzugefügt, damit verschlüsselte Daten lesbar bleiben. Entfernen Sie ihn erst, wenn licensing:keys:reencrypt fehlerfrei durchgelaufen ist.',
            'Die privaten Lizenzsignaturschlüssel liegen in einem dauerhaften Verzeichnis außerhalb des Release-Verzeichnisses (deploy/scripts/keys-setup.sh). Geben Sie den öffentlichen Schlüssel nur im Release-Prozess an die Produktseite weiter.',
            'Legen Sie Schlüssel niemals im Repository, in Chat-Tools oder per E-Mail ab; rotieren Sie jeden Schlüssel, bei dem Sie ein Leck vermuten, sofort.',
            'Geheimnisse von Zahlungs-, SMS- und E-Mail-Anbietern stehen nur in der .env-Datei auf dem Server; halten Sie ihre Berechtigungen in den Anbieter-Dashboards so eng wie möglich.',
        ],
    ],

    'security_headers' => [
        'heading' => 'Content Security Policy (CSP)',
        'steps' => [
            'CSP_PANEL_MODE für das Panel und CSP_PUBLIC_MODE für die öffentliche Website stehen standardmäßig auf enforce.',
            'Öffentliche Seiten werden zwischengespeichert, daher sind ihre Inline-Stile per Hash erlaubt; nicht zwischengespeicherte Seiten (Support, Status, Offline-Seite) verwenden pro Anfrage eine Nonce.',
            'Das Panel benötigt wegen Filament und Alpine Inline-Skripte und -Stile; die Einschränkungen für object, base, form und frame gelten trotzdem.',
            'Tragen Sie bei einem neuen externen Ursprung (Turnstile, Zahlungsanbieter) den passenden Schlüssel CSP_EXTRA_* ein; Verstöße erscheinen im Sicherheitslog als csp_violation und werden unter /csp-report gesammelt.',
        ],
    ],
    'discovery_files' => [
        'heading' => 'Discovery-Dateien',
        'steps' => [
            'security.txt: php artisan ops:security-txt:enable füllt den Kontakt aus der Support-E-Mail in den Allgemeinen Einstellungen, setzt das Ablaufdatum innerhalb eines Jahres und aktiviert die Datei. Später bearbeiten Sie sie auf der SEO-Seite unter Einstellungen; Administratoren werden vor Ablauf benachrichtigt.',
            'ads.txt und app-ads.txt sind bewusst deaktiviert: Diese Website zeigt keine Werbung und autorisiert keine Werbeverkäufer. Die Endpunkte liefern 404, statt eine leere Datei auszuliefern; sie werden auf der SEO-Seite aktiviert, sobald Werbung geschaltet wird.',
            'assetlinks.json: Tragen Sie Paketnamen und Signatur-Fingerabdruck der Android-App (TWA) in den PWA-Einstellungen ein; der Endpunkt liefert nur Inhalt, wenn beides gesetzt ist. Den Fingerabdruck finden Sie in der Play Console unter App-Signatur.',
        ],
    ],

    'checklist' => [
        'heading' => 'Checkliste',
        'steps' => [
            'ops:env:check --extensions --strict meldet weder Fehler noch Warnungen.',
            'billing:check-config ist sauber; mit iyzico und Stripe wurden eine echte Kartenzahlung und eine Erstattung getestet.',
            'Die Callback-URLs der Anbieter sind hinterlegt und je ein Testereignis erscheint in der Liste Zahlungsereignisse.',
            'Eine Test-E-Mail wurde per SMTP und eine Test-SMS über NetGSM versendet, und das IMAP-Postfach hat eine Bounce-Nachricht verarbeitet.',
            'Reverb läuft und eine Panel-Benachrichtigung trifft sofort ein. Die Meilisearch-Indizes sind aufgebaut und die Suche liefert Treffer.',
            'Ein Rechnungs-PDF lässt sich mit Chromium erzeugen.',
            'Supervisor-Worker und Cron laufen; die Seite Systemzustand ist grün.',
            'Das nächtliche Backup lief und seine Wiederherstellungsprüfung war erfolgreich; der Verschlüsselungsschlüssel ist getrennt gesichert.',
            'Die Lizenzsignaturschlüssel sind im dauerhaften Verzeichnis eingerichtet (licensing:keys:check).',
            'Das Sicherheitslog enthält keine neuen csp_violation-Einträge; alle öffentlichen Seiten öffnen ohne CSP-Fehler in der Browserkonsole.',
            'security.txt ist aktiviert und gültig; robots.txt, Sitemap und Manifest zeigen die richtige Domain.',
            'Nach dem Anlegen des ersten Administratorkontos wurden die Zeilen ADMIN_EMAIL und ADMIN_PASSWORD aus der .env-Datei entfernt.',
            'Das Einwilligungsbanner speichert nur die Entscheidung der Besucher; derzeit hängt kein Skript davon ab. Wird der Website ein Tracking-Skript hinzugefügt, muss die Einwilligungsprüfung in diesem Skript erfolgen.',
            'Die Seiten zu Nutzungsbedingungen und Datenschutz sind in jeder Sprache veröffentlicht (die Zustimmung an der Kasse verlinkt sie), und die Weiterleitung zum Zahlungsanbieter funktioniert im Browser ohne CSP-Verstoß.',
        ],
    ],
];
