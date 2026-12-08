<?php

/*
| Monitoring engine: command output.
*/

return [
    'dispatch' => [
        'queued' => 'Queued :monitors monitors for checking in :batches batches.',
    ],
    'probe' => [
        'not_found' => 'No monitor was found for this identifier.',
        'queued' => 'The check has been queued.',
        'result' => ':domain: :outcome (:latency ms)',
    ],
    'evaluate' => [
        'done' => 'Evaluation finished: :changed status changes, :reminders reminders.',
    ],
    'critical' => [
        'outage_title' => 'Suspected widespread outage',
        'outage_body' => ':failed of :total monitors failed in the same check round. The problem is most likely on this server’s outbound path; the results were ignored and no installation was marked down.',
        'stopped_title' => 'Monitoring engine stopped',
        'stopped_body_scheduler' => 'The scheduler heartbeat stopped (last beat: :since). Staleness evaluation is paused; check the scheduler.',
        'stopped_body_worker' => 'The queue worker is not picking up check jobs. Staleness evaluation is paused; check the monitoring queue worker.',
        'tls_title' => 'Certificate expiring soon',
        'tls_body' => 'The certificate of :domain expires in :days days (:date).',
    ],
    'heartbeat' => [
        'done' => 'Monitoring engine heartbeat recorded.',
    ],
    'reconcile' => [
        'done' => ':count passive signals reconciled.',
    ],
    'sync' => [
        'done' => ':count monitors created.',
    ],
    'status' => [
        'state' => 'Status',
        'count' => 'Monitors',
    ],
];
