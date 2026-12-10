<?php

/*
| Monitoring engine: command output.
*/

return [
    'dispatch' => [
        'queued' => 'Queued for checking. Monitors: :monitors; batches: :batches.',
    ],
    'probe' => [
        'not_found' => 'No monitor was found for this identifier.',
        'queued' => 'The check has been queued.',
        'result' => ':domain: :outcome (:latency ms)',
    ],
    'evaluate' => [
        'done' => 'Evaluation finished. Status changes: :changed; reminders: :reminders.',
    ],
    'critical' => [
        'outage_title' => 'Suspected widespread outage',
        'outage_body' => ':failed of :total monitors failed in the same check round. The problem is most likely on this server’s outbound path; the results were ignored and no installation was marked down.',
        'stopped_title' => 'Monitoring engine stopped',
        'stopped_body_scheduler' => 'The scheduler heartbeat stopped (last beat: :since). Staleness evaluation is paused; check the scheduler.',
        'stopped_body_worker' => 'The queue worker is not picking up check jobs. Staleness evaluation is paused; check the worker of the “:queue” queue.',
        'tls_title' => 'Certificate expiring soon',
        'tls_body' => '{0} The certificate of :domain expires today (:date).|{1} The certificate of :domain expires in :days day (:date).|[2,*] The certificate of :domain expires in :days days (:date).',
    ],
    'heartbeat' => [
        'done' => 'Monitoring engine heartbeat recorded.',
    ],
    'reconcile' => [
        'done' => ':count passive signal reconciled.|:count passive signals reconciled.',
    ],
    'sync' => [
        'done' => ':count monitor created.|:count monitors created.',
    ],
    'status' => [
        'state' => 'Status',
        'count' => 'Monitors',
    ],
];
