<?php

/*
| Live-Statusübersicht und öffentliche Statusseite: Seiten-, Störungs-, Abonnement-, E-Mail- und Verwaltungstexte.
*/

return [
    'status' => [
        'operational' => 'Betriebsbereit',
        'degraded' => 'Eingeschränkte Leistung',
        'partial_outage' => 'Teilausfall',
        'major_outage' => 'Schwerer Ausfall',
        'maintenance' => 'In Wartung',
    ],
    'page' => [
        'title' => 'Systemstatus',
        'description' => 'Aktueller Status der Dienste von :site, Ausfallhistorie der letzten 90 Tage und Wartungsankündigungen.',
    ],
    'maintenance' => [
        'generic' => 'Zur Verbesserung unserer Dienste werden geplante Wartungsarbeiten durchgeführt.',
        'title' => 'Geplante Wartung',
    ],
    'incident' => [
        'titles' => [
            'down' => 'Dienstausfall',
            'degraded' => 'Eingeschränkte Leistung',
            'stale' => 'Verbindungsproblem beim Dienst',
            'flapping' => 'Instabiles Dienstverhalten',
            'up' => 'Dienststörung',
            'pending' => 'Dienststörung',
            'paused' => 'Dienststörung',
            'maintenance' => 'Wartungsarbeiten',
        ],
        'stages' => [
            'investigating' => 'Wird untersucht',
            'identified' => 'Ursache gefunden',
            'monitoring' => 'Wird beobachtet',
            'resolved' => 'Behoben',
        ],
        'kinds' => [
            'investigating' => 'Wird untersucht',
            'identified' => 'Ursache gefunden',
            'monitoring' => 'Wird beobachtet',
            'resolved' => 'Behoben',
            'note' => 'Hinweis',
        ],
    ],
    'mail' => [
        'subject' => [
            'confirm' => 'Bestätigen Sie Ihr Abonnement der Statusseite von :site',
            'incident_published' => ':site: Neue Störung gemeldet',
            'incident_update' => ':site: Aktualisierung zu einer Störung',
            'incident_resolved' => ':site: Störung behoben',
            'maintenance' => ':site: Ankündigung geplanter Wartungsarbeiten',
        ],
        'heading' => [
            'confirm' => 'Statusbenachrichtigungen von :site',
            'incident_published' => 'Eine neue Störung wurde gemeldet',
            'incident_update' => 'Eine Störung wurde aktualisiert',
            'incident_resolved' => 'Eine Störung wurde behoben',
            'maintenance' => 'Ankündigung geplanter Wartungsarbeiten',
        ],
        'confirm_body' => 'Wir haben eine Anfrage zum Abonnieren der Statusbenachrichtigungen von :site erhalten. Klicken Sie auf die Schaltfläche unten, um das Abonnement zu starten.',
        'confirm_button' => 'Abonnement bestätigen',
        'confirm_ignore' => 'Wenn Sie diese Anfrage nicht gestellt haben, können Sie diese E-Mail ignorieren. Ohne Bestätigung erhalten Sie keine Benachrichtigungen.',
        'view_incident' => 'Details zur Störung anzeigen',
        'view_status' => 'Statusseite anzeigen',
        'footer' => 'Sie erhalten diese Nachricht, weil Sie die Statusseite von :site abonniert haben.',
        'unsubscribe' => 'Abbestellen',
    ],
    'components' => [
        'license_api' => [
            'name' => 'Lizenz-API',
            'description' => 'Dienst zur Aktivierung und Prüfung von Lizenzen.',
        ],
        'update_delivery' => [
            'name' => 'Update-Bereitstellung',
            'description' => 'Download neuer Release-Pakete.',
        ],
        'website' => [
            'name' => 'Website',
            'description' => 'Die öffentliche Website und der Kundenbereich.',
        ],
        'support' => [
            'name' => 'Support',
            'description' => 'Support-Tickets und E-Mail-Kommunikation.',
        ],
    ],
    'groups' => [
        'platform' => 'Plattformdienste',
    ],
    'checks' => [
        'LicenseApiCheck' => 'Prüfung der Lizenz-API',
        'UpdateDeliveryCheck' => 'Prüfung der Update-Bereitstellung',
        'WebsiteCheck' => 'Prüfung der Website',
        'SupportCheck' => 'Prüfung des Supports',
    ],
    'console' => [
        'refreshed' => 'Komponenten der Statusseite ausgewertet; geändert: :changed.',
    ],
    'panel' => [
        'live' => [
            'navigation' => 'Live-Statusübersicht',
            'title' => 'Live-Statusübersicht',
            'description' => 'Wird aktualisiert, sobald eine Installation ihren Status ändert; bei Verbindungsabbruch wechselt die Übersicht automatisch zur regelmäßigen Abfrage.',
            'connected' => 'Live',
            'polling' => 'Aktualisierung (:seconds s)',
            'strip_label' => 'Statusübersicht',
            'attention' => 'Handlungsbedarf',
            'open_incidents' => 'Offene Störungen: :count',
            'all_clear' => 'Keine Installation erfordert Aufmerksamkeit.',
            'feed' => 'Letzte Statuswechsel',
            'feed_empty' => 'Es wurden noch keine Statuswechsel erfasst.',
        ],
        'components' => [
            'model' => 'Statuskomponente',
            'plural' => 'Statuskomponenten',
            'none' => 'Keine',
            'sections' => [
                'content' => 'Inhalt',
                'behavior' => 'Verhalten',
            ],
            'fields' => [
                'name' => 'Name',
                'description' => 'Beschreibung',
                'key' => 'Schlüssel',
                'group_key' => 'Gruppe',
                'sort' => 'Reihenfolge',
                'check_class' => 'Interne Prüfung',
                'status_override' => 'Manueller Status',
                'is_public' => 'Auf der Statusseite anzeigen',
                'state' => 'Prüfergebnis',
            ],
            'help' => [
                'key' => 'Kleinbuchstaben, Ziffern und Unterstriche; dies ist eine dauerhafte Kennung.',
                'group_key' => 'Komponenten derselben Gruppe erscheinen auf der Seite unter einer gemeinsamen Überschrift.',
                'check_class' => 'Bei Auswahl wird der Status jede Minute automatisch ermittelt; ohne Auswahl gilt nur der manuelle Status.',
                'status_override' => 'Solange gesetzt, wird dieser Status statt des Prüfergebnisses angezeigt (bei Wartung oder bekannter Störung).',
                'is_public' => 'Ist die Option deaktiviert, ist die Komponente nur im Verwaltungsbereich sichtbar.',
            ],
        ],
    ],
    'tracker_issues' => '{1} An 1 der letzten :days Tage wurde eine Störung erfasst.|[2,*] An :count der letzten :days Tage wurden Störungen erfasst.',
];
