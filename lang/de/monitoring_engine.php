<?php

/*
| Überwachungs-Engine: Ausgaben der Befehle.
*/

return [
    'dispatch' => [
        'queued' => ':monitors Monitore wurden in :batches Gruppen zur Prüfung eingereiht.',
    ],
    'probe' => [
        'not_found' => 'Zu dieser Kennung wurde kein Monitor gefunden.',
        'queued' => 'Die Prüfung wurde eingereiht.',
        'result' => ':domain: :outcome (:latency ms)',
    ],
    'evaluate' => [
        'done' => 'Auswertung abgeschlossen: :changed Statusänderungen, :reminders Erinnerungen.',
    ],
    'critical' => [
        'outage_title' => 'Verdacht auf großflächigen Ausfall',
        'outage_body' => ':failed von :total Monitoren sind in derselben Prüfrunde ausgefallen. Das Problem liegt höchstwahrscheinlich auf dem ausgehenden Weg dieses Servers; die Ergebnisse wurden ignoriert und keine Installation wurde als ausgefallen markiert.',
        'stopped_title' => 'Überwachungsmodul gestoppt',
        'stopped_body_scheduler' => 'Der Scheduler-Herzschlag ist ausgeblieben (letzter Schlag: :since). Die Veraltet-Auswertung ist pausiert; prüfen Sie den Scheduler.',
        'stopped_body_worker' => 'Der Queue-Worker nimmt keine Prüfaufträge an. Die Veraltet-Auswertung ist pausiert; prüfen Sie den Monitoring-Queue-Worker.',
        'tls_title' => 'Zertifikat läuft bald ab',
        'tls_body' => 'Das Zertifikat von :domain läuft in :days Tagen ab (:date).',
    ],
    'heartbeat' => [
        'done' => 'Herzschlag der Überwachungs-Engine wurde geschrieben.',
    ],
    'reconcile' => [
        'done' => ':count passive Signale abgeglichen.',
    ],
    'sync' => [
        'done' => ':count Monitore wurden angelegt.',
    ],
    'status' => [
        'state' => 'Status',
        'count' => 'Monitore',
    ],
];
