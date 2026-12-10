<?php

/*
| Überwachungs-Engine: Ausgaben der Befehle.
*/

return [
    'dispatch' => [
        'queued' => 'Zur Prüfung eingereiht. Monitore: :monitors; Gruppen: :batches.',
    ],
    'probe' => [
        'not_found' => 'Zu dieser Kennung wurde kein Monitor gefunden.',
        'queued' => 'Die Prüfung wurde eingereiht.',
        'result' => ':domain: :outcome (:latency ms)',
    ],
    'evaluate' => [
        'done' => 'Auswertung abgeschlossen. Statusänderungen: :changed; Erinnerungen: :reminders.',
    ],
    'critical' => [
        'outage_title' => 'Verdacht auf großflächigen Ausfall',
        'outage_body' => ':failed von :total Monitoren sind in derselben Prüfrunde ausgefallen. Das Problem liegt höchstwahrscheinlich auf dem ausgehenden Weg dieses Servers; die Ergebnisse wurden ignoriert und keine Installation wurde als ausgefallen markiert.',
        'stopped_title' => 'Überwachungs-Engine gestoppt',
        'stopped_body_scheduler' => 'Der Scheduler-Herzschlag ist ausgeblieben (letzter Schlag: :since). Die Prüfung auf veraltete Signale ist pausiert; prüfen Sie den Scheduler.',
        'stopped_body_worker' => 'Der Queue-Worker nimmt keine Prüfaufträge an. Die Prüfung auf veraltete Signale ist pausiert; prüfen Sie den Worker der Queue „:queue“.',
        'tls_title' => 'Zertifikat läuft bald ab',
        'tls_body' => '{0} Das Zertifikat von :domain läuft heute ab (:date).|{1} Das Zertifikat von :domain läuft in :days Tag ab (:date).|[2,*] Das Zertifikat von :domain läuft in :days Tagen ab (:date).',
    ],
    'heartbeat' => [
        'done' => 'Herzschlag der Überwachungs-Engine wurde geschrieben.',
    ],
    'reconcile' => [
        'done' => ':count passives Signal abgeglichen.|:count passive Signale abgeglichen.',
    ],
    'sync' => [
        'done' => ':count Monitor wurde angelegt.|:count Monitore wurden angelegt.',
    ],
    'status' => [
        'state' => 'Status',
        'count' => 'Monitore',
    ],
];
