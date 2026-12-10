<?php

/*
| Bildirim olayı varsayılan metinleri: etiket, konu, e-posta gövdesi (Markdown) ve kısa metin (panel bildirimi / SMS).
| Yer tutucular `{{ yol }}` biçimindedir; kullanılabilir değişkenler `App\Enums\Comms\NotificationEvent` kataloğundadır.
| Yardımcılar: `{{ date:yol }}`, `{{ datetime:yol }}`, `{{ money:yol }}`.
*/

return [

    'actions' => [
        'open' => 'Details ansehen',
        'set_password' => 'Passwort festlegen',
        'reset_password' => 'Passwort zurücksetzen',
        'unlock' => 'Konto entsperren',
        'update_payment' => 'Zahlungsmethode aktualisieren',
        'view_ticket' => 'Ticket ansehen',
        'renew' => 'Lizenz verlängern',
        'rate' => 'Support bewerten',
    ],

    'user' => [
        'invited' => [
            'label' => 'Einladung zum Verwaltungsbereich',
            'subject' => 'Einladung zum Verwaltungsbereich von {{ brand.name }}',
            'body' => "Für Sie wurde ein Konto mit der Rolle „{{ role }}“ im Verwaltungsbereich von {{ brand.name }} angelegt. Legen Sie Ihr Passwort fest, um Ihr Konto zu nutzen.\n\nDieser Link ist {{ expires_hours }} Stunden gültig und kann nur einmal verwendet werden. Wenn Sie diese Einladung nicht erwartet haben, können Sie diese E-Mail ignorieren.",
        ],
        'password_reset_by_admin' => [
            'label' => 'Passwortzurücksetzung durch Administrator',
            'subject' => 'Link zum Zurücksetzen Ihres Passworts bei {{ brand.name }}',
            'body' => "Ein Administrator hat das Zurücksetzen des Passworts für Ihr Konto veranlasst. Legen Sie Ihr neues Passwort über den folgenden Link fest.\n\nDieser Link ist {{ expires_minutes }} Minuten gültig und kann nur einmal verwendet werden. Wenn Sie dies nicht erwartet haben, wenden Sie sich bitte an Ihren Administrator.",
        ],
        'mfa_reset' => [
            'label' => 'MFA zurückgesetzt',
            'subject' => 'MFA Ihres Kontos bei {{ brand.name }} wurde zurückgesetzt',
            'body' => "Ein Administrator hat die Multi-Faktor-Authentifizierung (MFA) Ihres Kontos zurückgesetzt. Bei der nächsten Anmeldung werden Sie aufgefordert, MFA neu einzurichten.\n\nWenn Sie dies nicht erwartet haben, ändern Sie Ihr Passwort und informieren Sie sofort Ihren Administrator.",
        ],
        'login_new_device' => [
            'label' => 'Anmeldung von neuem Gerät',
            'subject' => 'Neue Anmeldung bei Ihrem Konto von {{ brand.name }}',
            'body' => "Ihr Konto wurde soeben von einem Gerät oder Browser aus verwendet, der bisher nicht bekannt war.\n\nIP-Adresse: {{ ip }} — Browser: {{ agent }}\n\nWenn Sie das nicht waren, ändern Sie sofort Ihr Passwort und informieren Sie Ihren Administrator.",
            'short' => 'Neue Anmeldung bei Ihrem Konto von einem neuen Gerät (IP-Adresse: {{ ip }}).',
        ],
        'login_alert' => [
            'label' => 'Warnung vor fehlgeschlagenen Anmeldungen',
            'subject' => 'Sicherheitswarnung von {{ brand.name }}',
            'body' => 'Beim Konto „{{ target_name }}“ gab es viele fehlgeschlagene Anmeldeversuche; es wurde vorübergehend gesperrt.',
            'short' => 'Beim Konto „{{ target_name }}“ gab es viele fehlgeschlagene Anmeldeversuche; es wurde vorübergehend gesperrt.',
        ],
        'locked' => [
            'label' => 'Konto gesperrt',
            'subject' => 'Ein Konto wurde nach fehlgeschlagenen Anmeldungen gesperrt',
            'body' => 'Das Konto „{{ target_name }}“ wurde nach zahlreichen fehlgeschlagenen Anmeldeversuchen vorübergehend gesperrt. Die Versuche können Sie im Benutzerprotokoll nachvollziehen.',
            'short' => 'Das Konto „{{ target_name }}“ wurde nach fehlgeschlagenen Anmeldungen vorübergehend gesperrt.',
        ],
        'account_locked' => [
            'label' => 'Ihr Konto wurde gesperrt',
            'subject' => 'Ihr Konto wurde vorübergehend gesperrt',
            'body' => "Ihr Konto wurde wegen zahlreicher fehlgeschlagener Anmeldeversuche vorübergehend gesperrt. Waren diese Versuche von Ihnen, können Sie es nach Ablauf der Sperre erneut versuchen; möchten Sie nicht warten, entsperren Sie das Konto sofort über den folgenden Link.\n\nDieser Link ist {{ unlock_minutes }} Minuten gültig. Falls diese Versuche nicht von Ihnen stammen, ändern Sie nach dem Entsperren Ihr Passwort und informieren Sie Ihren Administrator.",
        ],
        'email_changed' => [
            'label' => 'E-Mail-Adresse geändert',
            'subject' => 'Die E-Mail-Adresse Ihres {{ brand.name }}-Kontos wurde geändert',
            'body' => "Die mit Ihrem Konto verknüpfte E-Mail-Adresse wurde geändert. Diese Nachricht geht zur Information an Ihre bisherige Adresse.\n\nFalls Sie diese Änderung nicht vorgenommen haben, informieren Sie umgehend Ihren Administrator.",
        ],
    ],

    'security' => [
        'sentinel_tamper' => [
            'label' => 'Manipulation am Systemkonto',
            'subject' => 'Kritisch: Manipulation am geschützten Systemkonto erkannt',
            'body' => 'Am geschützten Systemkonto wurde eine unbefugte Änderung oder eine Integritätsverletzung erkannt. Prüfen Sie umgehend das Aktivitätsprotokoll im Verwaltungsbereich und überprüfen Sie alle Zugangsdaten.',
            'short' => 'Kritisch: Manipulation am geschützten Systemkonto erkannt. Prüfen Sie jetzt das Aktivitätsprotokoll.',
        ],
    ],

    'license' => [
        'issued' => [
            'label' => 'Lizenz ausgestellt',
            'subject' => 'Ihre Lizenz ist bereit',
            'body' => "Für {{ customer.name }} wurde eine Lizenz für {{ plan.name }} ausgestellt. Lizenzschlüssel-Hinweis: {{ license.hint }}. Ihre Lizenz ist bis zum {{ date:license.expires_at }} gültig.\n\nDie Lizenzdetails und die Einrichtungsschritte finden Sie in Ihrem Konto.",
        ],
        'activated' => [
            'label' => 'Lizenz aktiviert',
            'subject' => 'Ihre Lizenz wurde aktiviert',
            'body' => "Die Lizenz ({{ license.hint }}) von {{ customer.name }} wurde auf {{ installation.domain }} aktiviert.\n\nFalls Sie dies nicht veranlasst haben, kontaktieren Sie uns bitte.",
        ],
        'expiring' => [
            'label' => 'Lizenz läuft ab',
            'subject' => 'Ihre Lizenz läuft in {{ days:license.days_left }} ab',
            'body' => "Die Lizenz für {{ plan.name }} ({{ license.hint }}) von {{ customer.name }} läuft am {{ date:license.expires_at }} ab, also in {{ days:license.days_left }}.\n\nVerlängern Sie die Lizenz vor Ablauf, um Unterbrechungen zu vermeiden.",
            'short' => 'Die Lizenz ({{ license.hint }}) von {{ customer.name }} läuft in {{ days:license.days_left }} ab.',
        ],
        'expired' => [
            'label' => 'Lizenz abgelaufen',
            'subject' => 'Ihre Lizenz ist abgelaufen',
            'body' => "Die Lizenz für {{ plan.name }} ({{ license.hint }}) von {{ customer.name }} ist am {{ date:license.expires_at }} abgelaufen.\n\nVerlängern Sie die Lizenz, damit der Dienst unterbrechungsfrei weiterläuft.",
            'short' => 'Die Lizenz ({{ license.hint }}) von {{ customer.name }} ist abgelaufen.',
        ],
        'suspended' => [
            'label' => 'Lizenz ausgesetzt',
            'subject' => 'Ihre Lizenz wurde ausgesetzt',
            'body' => "Die Lizenz ({{ license.hint }}) von {{ customer.name }} wurde ausgesetzt. Grund: {{ reason }}\n\nBitte kontaktieren Sie uns, damit wir das klären können.",
            'short' => 'Die Lizenz ({{ license.hint }}) von {{ customer.name }} wurde ausgesetzt: {{ reason }}',
        ],
        'revoked' => [
            'label' => 'Lizenz widerrufen',
            'subject' => 'Ihre Lizenz wurde widerrufen',
            'body' => "Die Lizenz ({{ license.hint }}) von {{ customer.name }} wurde widerrufen. Grund: {{ reason }}\n\nFalls Sie dies für einen Fehler halten, kontaktieren Sie uns bitte.",
            'short' => 'Die Lizenz ({{ license.hint }}) von {{ customer.name }} wurde widerrufen: {{ reason }}',
        ],
        'domain_conflict' => [
            'label' => 'Domainkonflikt bei Lizenz',
            'subject' => 'Domainkonflikt bei einer Lizenz',
            'body' => 'Die Lizenz ({{ license.hint }}) von {{ customer.name }} scheint an mehreren Stellen genutzt zu werden; kollidierende Domain: {{ domain }}. Prüfen Sie die Aktivierungen und schränken Sie die Lizenz bei Bedarf ein.',
            'short' => 'Domainkonflikt bei der Lizenz ({{ license.hint }}) von {{ customer.name }}: {{ domain }}',
        ],
        'activation_limit_reached' => [
            'label' => 'Aktivierungslimit erreicht',
            'subject' => 'Das Aktivierungslimit der Lizenz wurde erreicht',
            'body' => 'Die Lizenz ({{ license.hint }}) von {{ customer.name }} hat alle {{ limit }} zulässigen Aktivierungen erreicht. Um sie auf einer neuen Domain zu nutzen, entfernen Sie eine bestehende Aktivierung oder erweitern Sie Ihre Lizenz.',
            'short' => 'Die Lizenz ({{ license.hint }}) von {{ customer.name }} hat das Aktivierungslimit ({{ limit }}) erreicht.',
        ],
        'module_requested' => [
            'label' => 'Modulanfrage',
            'subject' => 'Neue Modulanfrage: {{ module.name }}',
            'body' => '{{ customer.name }} hat das Modul „{{ module.name }}“ für die Installation auf {{ installation.domain }} angefragt. Prüfen Sie die Anfrage und genehmigen oder lehnen Sie sie ab.',
            'short' => '{{ customer.name }} hat das Modul „{{ module.name }}“ angefragt ({{ installation.domain }}).',
        ],
        'module_granted' => [
            'label' => 'Modul freigeschaltet',
            'subject' => 'Das Modul „{{ module.name }}“ wurde Ihrer Lizenz hinzugefügt',
            'body' => 'Das Modul „{{ module.name }}“ wurde der Lizenz ({{ license.hint }}) von {{ customer.name }} hinzugefügt. Es wird bei der nächsten Lizenzprüfung Ihrer Installation automatisch aktiviert.',
        ],
        'check_failure_spike' => [
            'label' => 'Anstieg fehlgeschlagener Lizenzprüfungen',
            'subject' => 'Anstieg bei fehlgeschlagenen Lizenzprüfungen',
            'body' => 'In den letzten {{ window_minutes }} Minuten sind {{ failure_rate }} % der Lizenzprüfungen fehlgeschlagen. Prüfen Sie das Lizenzprüfungsprotokoll und den Signaturschlüssel.',
            'short' => 'Fehlgeschlagene Lizenzprüfungen nehmen zu: {{ failure_rate }} % in den letzten {{ window_minutes }} Minuten.',
        ],
    ],

    'release' => [
        'published' => [
            'label' => 'Version veröffentlicht',
            'subject' => 'Neue Version verfügbar: {{ release.version }}',
            'body' => "Die Version {{ release.version }} (Kanal {{ release.channel }}) wurde veröffentlicht.\n\n{{ release.notes }}\n\nSie können das Update auf der Update-Seite Ihres Verwaltungsbereichs starten.",
            'short' => 'Die Version {{ release.version }} (Kanal {{ release.channel }}) wurde veröffentlicht.',
        ],
        'withdrawn' => [
            'label' => 'Version zurückgezogen',
            'subject' => 'Version {{ release.version }} wurde zurückgezogen',
            'body' => "Die Version {{ release.version }} wurde zurückgezogen. Grund: {{ reason }}\n\nFalls Sie sie noch nicht installiert haben, installieren Sie sie nicht; falls doch, warten Sie auf die nächste Korrekturversion.",
            'short' => 'Version {{ release.version }} wurde zurückgezogen: {{ reason }}',
        ],
    ],

    'signing_key' => [
        'check_failed' => [
            'label' => 'Prüfung des Signaturschlüssels fehlgeschlagen',
            'subject' => 'Kritisch: Prüfung des Signaturschlüssels fehlgeschlagen',
            'body' => 'Die Prüfung des Signaturschlüssels ({{ key.fingerprint }}) ist fehlgeschlagen: {{ reason }}. Die Signierung von Update-Paketen und Lizenzantworten kann betroffen sein; prüfen Sie umgehend die Schlüsselverwaltung.',
            'short' => 'Kritisch: Prüfung des Signaturschlüssels ({{ key.fingerprint }}) fehlgeschlagen: {{ reason }}',
        ],
        'rotation_due' => [
            'label' => 'Rotation des Signaturschlüssels fällig',
            'subject' => 'Der Signaturschlüssel muss rotiert werden',
            'body' => 'Der Signaturschlüssel ({{ key.fingerprint }}) ist seit {{ days:key_age_days }} im Einsatz, die planmäßige Rotation ist daher fällig. Rotieren Sie den Schlüssel rechtzeitig, um Störungen zu vermeiden.',
            'short' => 'Der Signaturschlüssel ({{ key.fingerprint }}) ist seit {{ days:key_age_days }} im Einsatz; Rotation fällig.',
        ],
    ],

    'payment' => [
        'succeeded' => [
            'label' => 'Zahlung eingegangen',
            'subject' => 'Ihre Zahlung ist eingegangen',
            'body' => "Ihre Zahlung in Höhe von {{ money:payment.amount }} ist erfolgreich eingegangen. Bestellnummer: {{ order.number }}, Rechnungsnummer: {{ invoice.number }}.\n\nIhre Rechnung und die Zahlungsdetails finden Sie in Ihrem Konto. Vielen Dank.",
        ],
        'failed' => [
            'label' => 'Zahlung fehlgeschlagen',
            'subject' => 'Ihre Zahlung konnte nicht abgeschlossen werden',
            'body' => "Die Zahlung in Höhe von {{ money:payment.amount }} für {{ customer.name }} konnte nicht abgeschlossen werden. Grund: {{ reason }}\n\nBitte prüfen Sie die Zahlungsmethode und versuchen Sie es erneut.",
            'short' => 'Die Zahlung über {{ money:payment.amount }} für {{ customer.name }} ist fehlgeschlagen: {{ reason }}',
        ],
        'refunded' => [
            'label' => 'Zahlung erstattet',
            'subject' => 'Ihre Zahlung wurde erstattet',
            'body' => "Die Zahlung in Höhe von {{ money:payment.amount }} zur Rechnung {{ invoice.number }} von {{ customer.name }} wurde erstattet.\n\nJe nach Bank kann es einige Werktage dauern, bis die Erstattung auf Ihrem Konto sichtbar ist.",
            'short' => '{{ money:payment.amount }} zur Rechnung {{ invoice.number }} wurden erstattet ({{ customer.name }}).',
        ],
        'webhook_invalid' => [
            'label' => 'Ungültige Zahlungsbenachrichtigung',
            'subject' => 'Ungültig signierte Benachrichtigung des Zahlungsanbieters',
            'body' => 'Die Signatur einer Zahlungsbenachrichtigung von {{ provider }} konnte nicht verifiziert werden; die Anfrage wurde abgelehnt. Das kann ein Angriffsversuch oder ein falsch konfigurierter Webhook-Schlüssel sein; prüfen Sie die Zahlungseinstellungen.',
            'short' => 'Die Signatur einer Benachrichtigung von {{ provider }} konnte nicht verifiziert werden; sie wurde abgelehnt.',
        ],
        'mismatch' => [
            'label' => 'Abweichender Zahlungsbetrag',
            'subject' => 'Kritisch: Zahlungsbetrag oder Währung stimmt nicht überein',
            'body' => 'Die Zahlung von {{ provider }} passt nicht zur Bestellung {{ order.number }}. Erwartet: {{ expected_amount }}, eingegangen: {{ received_amount }}. Die Bestellung wurde nicht automatisch erfüllt; prüfen Sie die Zahlung manuell.',
            'short' => 'Kritisch: Betragsabweichung bei Bestellung {{ order.number }} (erwartet {{ expected_amount }}, eingegangen {{ received_amount }}).',
        ],
        'ledger_drift' => [
            'label' => 'Abweichung des Kontosaldos',
            'subject' => 'Kritisch: Kundensaldo im Hauptbuch stimmt nicht mit den Belegen überein',
            'body' => 'Der {{ currency }}-Saldo von {{ customer.name }} im Hauptbuch stimmt nicht mit der aus den Belegen berechneten Forderung überein. Erwartet: {{ expected_amount }}, im Hauptbuch: {{ actual_amount }}, Abweichung: {{ drift }}. Es wurde keine automatische Korrektur vorgenommen; prüfen Sie die Buchungen und die zugehörigen Belege.',
            'short' => 'Kritisch: Saldoabweichung bei {{ customer.name }} (erwartet {{ expected_amount }}, im Hauptbuch {{ actual_amount }}, Abweichung {{ drift }}).',
        ],
    ],

    'subscription' => [
        'renewal_upcoming' => [
            'label' => 'Verlängerung steht an',
            'subject' => 'Ihr Abonnement verlängert sich in Kürze',
            'body' => "Das Abonnement {{ plan.name }} für {{ customer.name }} verlängert sich am {{ date:subscription.renews_at }} zum Preis von {{ money:payment.amount }}.\n\nStellen Sie sicher, dass Ihre Zahlungsmethode aktuell ist; das Abonnement können Sie in Ihrem Konto verwalten.",
        ],
        'trial_ending' => [
            'label' => 'Testphase endet',
            'subject' => 'Ihre Testphase endet bald',
            'body' => "Die Testphase für {{ plan.name }} von {{ customer.name }} endet am {{ date:subscription.trial_ends_at }}. Danach verlängert sich das Abonnement nicht automatisch und Ihr Zugang zum Dienst wird beendet.\n\nUm ohne Unterbrechung fortzufahren, erwerben Sie vor dem Enddatum in Ihrem Konto einen Tarif.",
        ],
        'renewal_failed' => [
            'label' => 'Verlängerung fehlgeschlagen',
            'subject' => 'Ihr Abonnement konnte nicht verlängert werden',
            'body' => "Das Abonnement {{ plan.name }} für {{ customer.name }} konnte nicht verlängert werden; die Zahlung über {{ money:payment.amount }} wurde nicht eingezogen. Grund: {{ reason }}\n\nAktualisieren Sie die Zahlungsmethode, um eine Unterbrechung des Dienstes zu vermeiden.",
            'short' => 'Das Abonnement {{ plan.name }} für {{ customer.name }} konnte nicht verlängert werden: {{ reason }}',
        ],
        'renewed' => [
            'label' => 'Abonnement verlängert',
            'subject' => 'Ihr Abonnement wurde verlängert',
            'body' => 'Das Abonnement {{ plan.name }} für {{ customer.name }} wurde verlängert und {{ money:payment.amount }} abgebucht. Das nächste Verlängerungsdatum ist der {{ date:subscription.renews_at }}.',
        ],
        'cancelled' => [
            'label' => 'Abonnement gekündigt',
            'subject' => 'Ihr Abonnement wurde gekündigt',
            'body' => "Das Abonnement {{ plan.name }} für {{ customer.name }} wurde gekündigt und endet am {{ date:subscription.ends_at }}.\n\nFalls Sie es sich anders überlegen, können Sie das Abonnement vor dem Enddatum erneut starten.",
            'short' => 'Das Abonnement {{ plan.name }} für {{ customer.name }} wurde gekündigt; es endet am {{ date:subscription.ends_at }}.',
        ],
    ],

    'billing' => [
        'invoice_issued' => [
            'label' => 'Rechnung ausgestellt',
            'subject' => 'Ihre Rechnung {{ invoice.number }} liegt vor',
            'body' => "Die Rechnung {{ invoice.number }} wurde für {{ customer.name }} ausgestellt. Betrag: {{ money:invoice.total }}, Fälligkeitsdatum: {{ date:invoice.due_at }}.\n\nSie können die Rechnung in Ihrem Konto ansehen und herunterladen.",
        ],
        'invoice_overdue' => [
            'label' => 'Rechnung überfällig',
            'subject' => 'Die Rechnung {{ invoice.number }} ist überfällig',
            'body' => "Die Rechnung {{ invoice.number }} ({{ money:invoice.total }}) für {{ customer.name }} war am {{ date:invoice.due_at }} fällig; die Zahlung ist noch nicht eingegangen.\n\nBitte begleichen Sie den Betrag schnellstmöglich, damit der Dienst nicht beeinträchtigt wird.",
            'short' => 'Die Rechnung {{ invoice.number }} ist überfällig ({{ customer.name }}, {{ money:invoice.total }}).',
        ],
    ],

    'support' => [
        'ticket_received' => [
            'label' => 'Anfrage eingegangen',
            'subject' => 'Ihre Supportanfrage ist eingegangen (#{{ ticket.number }})',
            'body' => "Wir haben Ihre Supportanfrage „{{ ticket.subject }}“ erhalten. Ihre Ticketnummer lautet {{ ticket.number }}.\n\nUnser Team meldet sich in Kürze bei Ihnen. Sie können auf diese E-Mail antworten, um weitere Informationen zu Ihrer Anfrage nachzureichen.",
        ],
        'ticket_lookup' => [
            'label' => 'Link zu Support-Anfragen',
            'subject' => 'Ihr Link zu Ihren Support-Anfragen',
            'body' => "Über den folgenden Link sehen Sie Ihre Support-Anfragen ein. Der Link ist nur begrenzt gültig und wurde ausschließlich an Ihre Adresse gesendet.\n\nFalls Sie diese Anfrage nicht gestellt haben, können Sie diese E-Mail ignorieren.",
        ],
        'ticket_created' => [
            'label' => 'Neues Support-Ticket',
            'subject' => 'Neues Support-Ticket: #{{ ticket.number }}',
            'short' => '{{ customer.name }} hat ein neues Ticket eröffnet: #{{ ticket.number }} — {{ ticket.subject }}',
        ],
        'ticket_assigned' => [
            'label' => 'Ticket zugewiesen',
            'subject' => 'Ihnen wurde ein Support-Ticket zugewiesen: #{{ ticket.number }}',
            'body' => 'Das Ticket #{{ ticket.number }} „{{ ticket.subject }}“ wurde Ihnen von {{ assigned_by }} zugewiesen.',
            'short' => 'Ticket #{{ ticket.number }} wurde Ihnen zugewiesen ({{ assigned_by }}).',
        ],
        'ticket_replied_staff' => [
            'label' => 'Ticket beantwortet',
            'subject' => 'Ihre Supportanfrage wurde beantwortet (#{{ ticket.number }})',
            'body' => "{{ agent.name }} hat auf Ihre Anfrage „{{ ticket.subject }}“ geantwortet:\n\n> {{ reply.excerpt }}\n\nÜber den folgenden Link sehen Sie die vollständige Antwort und können reagieren; alternativ antworten Sie einfach auf diese E-Mail.",
        ],
        'ticket_replied_customer' => [
            'label' => 'Kundenantwort',
            'subject' => 'Kundenantwort zu Ticket #{{ ticket.number }}',
            'short' => '{{ customer.name }} hat auf Ticket #{{ ticket.number }} geantwortet: {{ ticket.subject }}',
        ],
        'ticket_sla_warning' => [
            'label' => 'SLA-Warnung',
            'subject' => 'SLA-Frist läuft bald ab: #{{ ticket.number }}',
            'body' => 'Die SLA-Zielzeit für Ticket #{{ ticket.number }} „{{ ticket.subject }}“ läuft am {{ datetime:sla.due_at }} ab. Bearbeiten Sie das Ticket vorrangig, um eine Verletzung zu verhindern.',
            'short' => 'Die SLA-Zielzeit von Ticket #{{ ticket.number }} läuft am {{ datetime:sla.due_at }} ab.',
        ],
        'ticket_sla_breached' => [
            'label' => 'SLA verletzt',
            'subject' => 'Kritisch: SLA verletzt: #{{ ticket.number }}',
            'body' => 'Die SLA-Zielzeit ({{ datetime:sla.due_at }}) für Ticket #{{ ticket.number }} „{{ ticket.subject }}“ wurde überschritten. Bearbeiten Sie das Ticket sofort und eskalieren Sie bei Bedarf.',
            'short' => 'Kritisch: Die SLA-Zielzeit ({{ datetime:sla.due_at }}) von Ticket #{{ ticket.number }} wurde überschritten.',
        ],
        'ticket_resolved' => [
            'label' => 'Ticket gelöst',
            'subject' => 'Ihre Supportanfrage wurde gelöst (#{{ ticket.number }})',
            'body' => "Ihre Anfrage „{{ ticket.subject }}“ wurde als gelöst markiert.\n\nBesteht das Problem weiter, können Sie das Ticket durch eine Antwort wieder öffnen.",
        ],
        'csat_request' => [
            'label' => 'Zufriedenheitsumfrage',
            'subject' => 'Wie zufrieden waren Sie mit dem Support?',
            'body' => 'Ihre Anfrage #{{ ticket.number }} „{{ ticket.subject }}“ wurde gelöst. Die Bewertung des Services dauert nur wenige Sekunden; Ihr Feedback hilft uns, unseren Support zu verbessern.',
        ],
    ],

    'monitoring' => [
        'installation_down' => [
            'label' => 'Installation ausgefallen',
            'subject' => 'Installation nicht erreichbar: {{ installation.name }}',
            'body' => "Die Installation {{ installation.name }} ({{ installation.domain }}) ist seit {{ datetime:since }} nicht erreichbar. Grund: {{ reason }}\n\nPrüfen Sie den Status der Installation und die letzten Prüfergebnisse auf der Überwachungsseite.",
            'short' => 'Kritisch: {{ installation.name }} ({{ installation.domain }}) ist seit {{ datetime:since }} nicht erreichbar: {{ reason }}',
        ],
        'installation_degraded' => [
            'label' => 'Installation beeinträchtigt',
            'subject' => 'Leistung der Installation beeinträchtigt: {{ installation.name }}',
            'short' => '{{ installation.name }} ({{ installation.domain }}) antwortet langsam: {{ reason }}',
        ],
        'installation_stale' => [
            'label' => 'Installation ohne Lebenszeichen',
            'subject' => 'Kein Lebenszeichen von Installation: {{ installation.name }}',
            'short' => 'Von {{ installation.name }} ({{ installation.domain }}) wurde seit {{ datetime:last_seen_at }} kein Lebenszeichen empfangen.',
        ],
        'installation_flapping' => [
            'label' => 'Installation instabil',
            'subject' => 'Status der Installation schwankt: {{ installation.name }}',
            'short' => '{{ installation.name }} ({{ installation.domain }}) hat in kurzer Zeit {{ transitions }}-mal den Status gewechselt.',
        ],
        'installation_recovered' => [
            'label' => 'Installation wiederhergestellt',
            'subject' => 'Installation wieder erreichbar: {{ installation.name }}',
            'body' => 'Die Installation {{ installation.name }} ({{ installation.domain }}) ist wieder erreichbar. Ausfallzeit: {{ duration }}.',
            'short' => '{{ installation.name }} ist wieder erreichbar (Ausfallzeit: {{ duration }}).',
        ],
        'incident_opened' => [
            'label' => 'Störung eröffnet',
            'subject' => 'Dienststörung: {{ incident.title }}',
            'body' => "Es wurde eine Dienststörung eröffnet: {{ incident.title }}\n\n{{ incident.summary }}\n\nDen Verlauf können Sie auf der Statusseite und im Überwachungsbereich verfolgen.",
            'short' => 'Störung eröffnet: {{ incident.title }}',
        ],
        'incident_resolved' => [
            'label' => 'Störung behoben',
            'subject' => 'Dienststörung behoben: {{ incident.title }}',
            'body' => "Die folgende Dienststörung wurde behoben: {{ incident.title }}\n\n{{ incident.summary }}\n\nWir bitten die Unannehmlichkeiten zu entschuldigen.",
            'short' => 'Störung behoben: {{ incident.title }}',
        ],
    ],

    'seo' => [
        'security_txt_expiring' => [
            'label' => 'security.txt läuft ab',
            'subject' => 'Die Datei security.txt läuft bald ab',
            'body' => 'Die Datei security.txt läuft am {{ date:expires_at }} ab, also in {{ days:days_left }}. Erneuern Sie die Datei, damit Sicherheitsforscher weiterhin aktuelle Kontaktdaten finden.',
            'short' => 'Die Datei security.txt läuft in {{ days:days_left }} ab ({{ date:expires_at }}).',
        ],
        'audit_regression' => [
            'label' => 'SEO-Audit verschlechtert',
            'subject' => 'Im SEO-Audit wurde eine Verschlechterung festgestellt',
            'short' => 'Das letzte SEO-Audit hat {{ issue_count }} neue Probleme gefunden.',
        ],
    ],

    'pwa' => [
        'health_degraded' => [
            'label' => 'PWA-Zustand beeinträchtigt',
            'subject' => 'Die Zustandsprüfung der App (PWA) meldet Probleme',
            'short' => 'Der PWA-Zustandsbericht enthält {{ issue_count }} Probleme.',
        ],
    ],

    'system' => [
        'digest_daily' => [
            'label' => 'Tägliche Zusammenfassung',
            'subject' => 'Ihre tägliche Benachrichtigungszusammenfassung: {{ digest.count }} Benachrichtigungen',
            'body' => "In den letzten 24 Stunden haben Sie {{ digest.count }} Benachrichtigungen mit niedriger Priorität erhalten:\n\n{{ digest.items }}\n\nSie können diese Zusammenfassung auf der Seite „Meine Benachrichtigungseinstellungen“ deaktivieren.",
        ],
        'queue_failures_high' => [
            'label' => 'Viele Warteschlangenfehler',
            'subject' => 'Die Zahl fehlgeschlagener Warteschlangen-Jobs hat den Schwellenwert überschritten',
            'body' => 'Die Zahl fehlgeschlagener Warteschlangen-Jobs ist auf {{ failed_count }} gestiegen (Schwellenwert: {{ threshold }}). Prüfen Sie die fehlgeschlagenen Jobs; wiederholen Sie sie oder beheben Sie bei Bedarf die Ursache.',
            'short' => 'Fehlgeschlagene Warteschlangen-Jobs: {{ failed_count }} (Schwellenwert: {{ threshold }}).',
        ],
        'mail_failover_activated' => [
            'label' => 'E-Mail-Failover aktiviert',
            'subject' => 'Der E-Mail-Versand wurde auf den Ersatztreiber umgestellt',
            'body' => 'Da der primäre E-Mail-Treiber ({{ from_driver }}) nicht geantwortet hat, wurde der Versand auf den Ersatztreiber ({{ to_driver }}) umgestellt. Prüfen Sie die Einstellungen des primären Treibers und den Status des Anbieters.',
            'short' => 'Der E-Mail-Versand wurde von {{ from_driver }} auf {{ to_driver }} umgestellt.',
        ],
        'mail_bounce_rate_high' => [
            'label' => 'Hohe E-Mail-Bounce-Rate',
            'subject' => 'Die E-Mail-Bounce-Rate hat den Schwellenwert überschritten',
            'body' => 'Der Anteil dauerhaft zurückgewiesener E-Mails hat {{ bounce_rate }} % erreicht (Schwellenwert: {{ threshold }} %). Um den Ruf der Absenderdomain zu schützen, prüfen Sie die Empfängerliste und die DNS-Einträge (SPF, DKIM, DMARC).',
            'short' => 'E-Mail-Bounce-Rate: {{ bounce_rate }} % (Schwellenwert: {{ threshold }} %).',
        ],
        'sms_balance_low' => [
            'label' => 'SMS-Guthaben niedrig',
            'subject' => 'Das Guthaben beim SMS-Anbieter liegt unter dem Schwellenwert',
            'body' => 'Das Guthaben beim SMS-Anbieter ist auf {{ balance }} gesunken (Schwellenwert: {{ threshold }}). Ist es aufgebraucht, können keine SMS-Benachrichtigungen mehr versendet werden; laden Sie das Guthaben auf.',
            'short' => 'SMS-Guthaben niedrig: {{ balance }} (Schwellenwert: {{ threshold }}).',
        ],
        'sms_failure_spike' => [
            'label' => 'Anstieg bei SMS-Fehlern',
            'subject' => 'Anstieg bei fehlgeschlagenen SMS-Sendungen',
            'body' => 'Die SMS-Fehlerrate der letzten Sendungen ist auf {{ failure_rate }} % gestiegen. Prüfen Sie die Zugangsdaten des Anbieters, das Guthaben und die Freigabe der Absenderkennung.',
            'short' => 'Die SMS-Fehlerrate ist auf {{ failure_rate }} % gestiegen.',
        ],
        'scheduler_stalled' => [
            'label' => 'Zeitplaner angehalten',
            'subject' => 'Kritisch: Geplante Aufgaben laufen nicht',
            'body' => 'Das letzte Lebenszeichen des Zeitplaners wurde am {{ datetime:last_seen_at }} empfangen. Geplante Aufgaben (Kursaktualisierung, Lizenzprüfung, Sicherung) laufen möglicherweise nicht; prüfen Sie den Cron-Eintrag auf dem Server.',
            'short' => 'Kritisch: Der Zeitplaner steht; letztes Lebenszeichen {{ datetime:last_seen_at }}.',
        ],
        'backup_failed' => [
            'label' => 'Sicherung fehlgeschlagen',
            'subject' => 'Sicherung fehlgeschlagen: {{ backup.name }}',
            'body' => "Die Sicherung „{{ backup.name }}“ konnte nicht abgeschlossen werden. Grund: {{ reason }}\n\nOhne funktionierende Sicherung besteht die Gefahr von Datenverlust; beheben Sie das Problem und starten Sie die Sicherung manuell neu.",
            'short' => 'Sicherung fehlgeschlagen: {{ backup.name }} — {{ reason }}',
        ],
        'health_check_failed' => [
            'label' => 'Zustandsprüfung fehlgeschlagen',
            'subject' => 'Systemzustandsprüfung fehlgeschlagen: {{ check.name }}',
            'body' => "Die Zustandsprüfung „{{ check.name }}“ ist fehlgeschlagen: {{ reason }}\n\nDetails finden Sie auf der Seite zum Systemzustand.",
            'short' => 'Zustandsprüfung fehlgeschlagen: {{ check.name }} — {{ reason }}',
        ],
        'disk_space_low' => [
            'label' => 'Speicherplatz knapp',
            'subject' => 'Der Speicherplatz auf dem Server wird knapp',
            'body' => 'Die Festplattenauslastung hat {{ usage_percent }} % erreicht (Schwellenwert: {{ threshold }} %). Ist der Speicher voll, können Sicherungen, Uploads und Datenbankschreibvorgänge ausfallen; räumen Sie alte Sicherungen und Protokolle auf.',
            'short' => 'Festplattenauslastung: {{ usage_percent }} % (Schwellenwert: {{ threshold }} %).',
        ],
    ],

    'webhook' => [
        'endpoint_disabled' => [
            'label' => 'Webhook-Endpunkt deaktiviert',
            'subject' => 'Webhook-Endpunkt deaktiviert: {{ endpoint.name }}',
            'body' => "Der Webhook-Endpunkt „{{ endpoint.name }}“ wurde deaktiviert. Grund: {{ reason }}\n\nBeheben Sie das Problem am Endpunkt und aktivieren Sie ihn auf der Webhook-Seite wieder.",
            'short' => 'Der Webhook-Endpunkt „{{ endpoint.name }}“ wurde deaktiviert: {{ reason }}',
        ],
    ],

    'api' => [
        'token_expiring' => [
            'label' => 'API-Token läuft ab',
            'subject' => 'Ihr API-Token läuft bald ab: {{ token.name }}',
            'body' => 'Der API-Token „{{ token.name }}“ läuft am {{ date:token.expires_at }} ab, also in {{ days:days_left }}. Erstellen Sie einen neuen Token, damit Integrationen, die diesen verwenden, nicht unterbrochen werden.',
            'short' => 'Der API-Token „{{ token.name }}“ läuft in {{ days:days_left }} ab.',
        ],
        'token_abuse_suspected' => [
            'label' => 'Missbrauch eines API-Tokens',
            'subject' => 'Verdächtige Nutzung eines API-Tokens: {{ token.name }}',
            'body' => 'Mit dem Token „{{ token.name }}“ wurden von {{ ip }} aus {{ attempts }} aufeinanderfolgende abgelehnte oder gedrosselte Anfragen gestellt. Der Token könnte kompromittiert sein; widerrufen Sie ihn bei Bedarf.',
            'short' => 'Verdächtige Nutzung des Tokens „{{ token.name }}“: {{ attempts }} abgelehnte Anfragen von {{ ip }}.',
        ],
    ],

];
