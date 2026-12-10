<?php

use App\Filament\Pages\Ops\LogViewer;
use App\Models\User;
use App\Services\Ops\Logs\LogReader;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;

beforeEach(function () {
    // Gerçek storage/logs dizinine dokunulmaz: okuyucu geçici bir depolama kökünde çalışır.
    $this->originalStoragePath = storage_path();
    $this->temporaryStorage = sys_get_temp_dir().'/ops-log-viewer-'.bin2hex(random_bytes(6));
    mkdir($this->temporaryStorage.'/logs', 0o755, true);
    app()->useStoragePath($this->temporaryStorage);

    $this->logFile = storage_path('logs/security-2099-01-01.log');
    $lines = [];
    foreach (range(1, 700) as $index) {
        $lines[] = "[2099-01-01 00:00:00] testing.INFO: olay {$index}";
    }
    $lines[] = '[2099-01-01 00:00:00] testing.WARNING: giris Authorization: Bearer abc.def.ghi ve password=hunter2';
    file_put_contents($this->logFile, implode("\n", $lines)."\n");
});

afterEach(function () {
    app()->useStoragePath($this->originalStoragePath);
    File::deleteDirectory($this->temporaryStorage);
});

it('reads only the last lines, newest first, with secrets masked', function () {
    $lines = app(LogReader::class)->tail('security');

    expect($lines)->toHaveCount(500)
        ->and($lines[0])->toContain('giris')->not->toContain('hunter2')->not->toContain('abc.def.ghi')
        ->and($lines[1])->toContain('olay 700');
});

it('refuses channels outside the allow list including path tricks', function (string $channel) {
    expect(app(LogReader::class)->tail($channel))->toBe([]);
})->with(['laravel', '../.env', 'security/../../.env', '', 'single']);

it('shows the page to administrators and denies other roles', function () {
    $this->actingAs(User::factory()->owner()->create());
    $this->get('/admin/system/logs')->assertOk()->assertSee(__('ops_panel.logs.title'));

    Livewire::test(LogViewer::class)->assertSee('olay 700')->assertDontSee('hunter2');

    foreach (['editor', 'support', 'viewer'] as $role) {
        auth()->logout();
        $this->actingAs(User::factory()->{$role}()->create());
        $this->get('/admin/system/logs')->assertForbidden();
    }
});

it('cannot be pointed at an arbitrary channel through the livewire property', function () {
    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(LogViewer::class)->set('channel', '../.env')->assertDontSee('APP_KEY')->assertSee(__('ops_panel.logs.empty'));
});
