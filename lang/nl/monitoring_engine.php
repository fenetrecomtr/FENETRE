<?php

/*
| Monitoringengine: uitvoer van opdrachten.
*/

return [
    'dispatch' => [
        'queued' => ':monitors monitoren zijn in :batches groepen in de wachtrij gezet voor controle.',
    ],
    'probe' => [
        'not_found' => 'Voor deze identificatie is geen monitor gevonden.',
        'queued' => 'De controle is in de wachtrij gezet.',
        'result' => ':domain: :outcome (:latency ms)',
    ],
    'evaluate' => [
        'done' => 'Beoordeling voltooid: :changed statuswijzigingen, :reminders herinneringen.',
    ],
    'critical' => [
        'outage_title' => 'Vermoeden van grootschalige storing',
        'outage_body' => ':failed van :total monitors zijn in dezelfde controleronde uitgevallen. Het probleem ligt vermoedelijk bij de uitgaande verbinding van deze server; de resultaten zijn genegeerd en geen enkele installatie is als offline gemarkeerd.',
        'stopped_title' => 'Monitoringmodule gestopt',
        'stopped_body_scheduler' => 'De hartslag van de scheduler is gestopt (laatste hartslag: :since). De beoordeling van verouderde meldingen is gepauzeerd; controleer de scheduler.',
        'stopped_body_worker' => 'De queue-worker pakt geen controletaken op. De beoordeling van verouderde meldingen is gepauzeerd; controleer de worker van de monitoringqueue.',
        'tls_title' => 'Certificaat verloopt binnenkort',
        'tls_body' => 'Het certificaat van :domain verloopt over :days dagen (:date).',
    ],
    'heartbeat' => [
        'done' => 'De hartslag van de monitoringengine is vastgelegd.',
    ],
    'reconcile' => [
        'done' => ':count passieve signalen afgestemd.',
    ],
    'sync' => [
        'done' => ':count monitoren zijn aangemaakt.',
    ],
    'status' => [
        'state' => 'Status',
        'count' => 'Monitoren',
    ],
];
