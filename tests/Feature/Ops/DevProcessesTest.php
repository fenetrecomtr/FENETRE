<?php

use App\Support\Ops\DevProcesses;
use Illuminate\Foundation\DevCommands;

it('starts a worker for every configured queue plus the scheduler under composer dev', function () {
    DevProcesses::register();

    $commands = collect(DevCommands::commands())->keyBy('name');
    $listened = $commands->only(['queue', 'monitoring', 'ops'])->pluck('command')->implode(' ');

    expect($commands->has('schedule'))->toBeTrue()
        ->and($commands['schedule']['command'])->toContain('schedule:work');

    foreach ((array) config('ops.deploy.queues') as $queue) {
        expect($listened)->toContain($queue);
    }
});

it('keeps the long ops queue on its own connection, away from the main worker', function () {
    DevProcesses::register();

    $commands = collect(DevCommands::commands())->keyBy('name');

    expect($commands['queue']['command'])->not->toContain('--queue=ops')->not->toContain(',ops')
        ->and($commands['ops']['command'])->toContain('queue:listen '.config('ops.backup.queue.connection'));
});
