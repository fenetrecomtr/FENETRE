<?php

use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;

/**
 * Zamanlayıcı bütünlüğü: `routes/console/*` içindeki her komut kayıtlı bir Artisan komutuna işaret etmeli, aynı komut aynı
 * dakikaya iki kez yazılmamalı ve uzun süren görevler kendi üzerine binmemelidir (`withoutOverlapping`).
 */
function integrationScheduledEvents(): array
{
    return app(Schedule::class)->events();
}

/** Komut satırı olaylarının Artisan komut adı (`php artisan <ad> ...`); geri çağırma olaylarında null. */
function integrationCommandName(Event $event): ?string
{
    return $event instanceof CallbackEvent || ! preg_match("/'artisan'\\s+([A-Za-z0-9:_-]+)/", $event->command, $matches) ? null : $matches[1];
}

it('schedules only commands that are registered with artisan', function () {
    $registered = array_keys(Artisan::all());
    $unknown = [];

    foreach (integrationScheduledEvents() as $event) {
        $name = integrationCommandName($event);

        if ($name !== null && ! in_array($name, $registered, true)) {
            $unknown[] = $name;
        }
    }

    expect($unknown)->toBe([])->and(count(integrationScheduledEvents()))->toBeGreaterThan(30);
});

it('never schedules the same command and expression twice', function () {
    $seen = [];
    $duplicates = [];

    foreach (integrationScheduledEvents() as $event) {
        $key = $event->expression.' '.($event instanceof CallbackEvent ? $event->description : $event->command);

        if (isset($seen[$key])) {
            $duplicates[] = $key;
        }

        $seen[$key] = true;
    }

    expect($duplicates)->toBe([]);
});

it('keeps every scheduled task from overlapping itself', function () {
    // `model:prune` kısa, idempotent bir silme işidir; binme zararsızdır ve sahibi (`routes/console/ops.php`) ayrıca yönetir.
    $tolerated = ['model:prune'];

    $unsafe = collect(integrationScheduledEvents())
        ->reject(fn (Event $event): bool => $event->withoutOverlapping)
        ->map(fn (Event $event): string => integrationCommandName($event) ?? 'callback')
        ->reject(fn (string $name): bool => in_array($name, $tolerated, true))
        ->values()
        ->all();

    expect($unsafe)->toBe([]);
});

it('runs the integration sweeps on one server at a time at the documented cadences', function () {
    $sweeps = collect(integrationScheduledEvents())
        ->filter(fn (Event $event): bool => integrationCommandName($event) === 'integration:sweep')
        ->mapWithKeys(fn (Event $event): array => [$event->expression => $event]);

    expect($sweeps->keys()->all())->toBe(['*/10 * * * *', '25 * * * *', '0 8 * * *'])
        ->and($sweeps->every(fn (Event $event): bool => $event->onOneServer && $event->withoutOverlapping))->toBeTrue();
});

it('lists every queue the application uses in the deploy configuration and the worker template', function () {
    $used = array_unique(array_merge(array_values(config('comms.queues')), array_values(config('monitoring.queues'))));
    $workers = (string) file_get_contents(base_path('deploy/supervisor/site.conf.example'));

    foreach ($used as $queue) {
        expect(config('ops.deploy.queues'))->toContain($queue)
            ->and($workers)->toContain($queue);
    }
});
