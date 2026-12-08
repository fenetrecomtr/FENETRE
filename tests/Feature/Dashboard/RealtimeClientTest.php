<?php

use App\Models\User;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\View;

it('passes the client signal gate unit tests (Node built-in runner)', function () {
    $node = trim((string) shell_exec('command -v node'));

    if ($node === '') {
        $this->markTestSkipped('Node bulunamadi.');
    }

    $result = Process::path(base_path())->timeout(60)->run([$node, '--test', 'tests/Unit/Dashboard/Js/']);

    expect($result->successful())->toBeTrue($result->output().$result->errorOutput());
});

it('renders the realtime status dot next to the search trigger with all three state labels', function () {
    $this->actingAs(User::factory()->owner()->create());

    $html = View::make('livewire.search.palette-button')->render();

    expect($html)->toContain('class="realtime-status"')
        ->and($html)->toContain('aria-live="polite"')
        ->and($html)->toContain(e(__('search_panel.realtime.connected')))
        ->and($html)->toContain(e(__('search_panel.realtime.connecting')))
        ->and($html)->toContain(e(__('search_panel.realtime.unavailable')));
});

it('keeps the client wired to the signal gate and the status event', function () {
    $source = file_get_contents(resource_path('js/panel/modules/realtime.js'));

    expect($source)->toContain("from './realtime-signals.js'")
        ->and($source)->toContain('panel-realtime-state');
});

it('binds the realtime server host to loopback in the example environment', function () {
    expect(file_get_contents(base_path('.env.example')))->toContain('REVERB_SERVER_HOST=127.0.0.1');
});
