<?php

use App\Enums\Monitoring\MonitorSource;
use App\Models\Monitoring\InstallationMonitor;
use App\Services\Monitoring\Core\MonitorLifecycle;
use App\Services\Monitoring\Passive\HeartbeatService;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Route;

/** Rota dosyası açılışta bir kez yüklenir; özelliği açıp dosyayı test için yeniden yükler. */
function enableHeartbeatRoutes(): void
{
    config(['monitoring.heartbeat.enabled' => true, 'monitoring.heartbeat.prefix' => 'monitor']);
    Route::middleware('api')->prefix('api')->group(base_path('routes/api/monitoring.php'));
    app('router')->getRoutes()->refreshNameLookups();
}

beforeEach(function (): void {
    Date::setTestNow('2026-12-03 12:00:00');
    $this->token = 'AbCdEfGhIjKlMnOpQrStUvWxYz0123456789abcd';
    $this->monitor = InstallationMonitor::factory()->create([
        'heartbeat_token_hash' => hash('sha256', $this->token),
        'heartbeat_token_hint' => substr($this->token, 0, 8),
    ]);
});

it('registers no heartbeat route while the feature is off', function (): void {
    $this->getJson('/api/monitor/heartbeat/'.$this->token)->assertNotFound();

    expect($this->monitor->fresh()->last_passive_at)->toBeNull();
});

it('accepts a valid token with an empty 204 response and records the signal', function (): void {
    enableHeartbeatRoutes();

    $this->postJson('/api/monitor/heartbeat/'.$this->token, ['version' => '5.1.0'])->assertNoContent();
    $this->getJson('/api/monitor/heartbeat/'.$this->token)->assertNoContent();

    $monitor = $this->monitor->fresh();
    expect($monitor->last_passive_at)->not->toBeNull()
        ->and($monitor->reported_version)->toBe('5.1.0')
        // Heartbeat müşterinin kendi cron'udur: izleyicinin kaynağını lisansa çevirmez.
        ->and($monitor->source)->toBe(MonitorSource::Manual);
});

it('answers 404 for unknown or malformed tokens alike', function (string $token): void {
    enableHeartbeatRoutes();

    $this->postJson('/api/monitor/heartbeat/'.$token)->assertNotFound();
})->with(['wrong token' => 'ZZZZZZZZZZZZZZZZZZZZZZZZZZZZZZZZZZZZZZZZ', 'too short' => 'abc', 'bad characters' => 'AbCdEfGhIjKlMnOpQrStUvWxYz--!!']);

it('rejects oversized bodies', function (): void {
    enableHeartbeatRoutes();

    $this->postJson('/api/monitor/heartbeat/'.$this->token, ['note' => str_repeat('x', 3000)])->assertStatus(413);
});

it('limits calls per token', function (): void {
    enableHeartbeatRoutes();

    foreach (range(1, 6) as $_) {
        $this->postJson('/api/monitor/heartbeat/'.$this->token)->assertNoContent();
    }

    $this->postJson('/api/monitor/heartbeat/'.$this->token)->assertStatus(429);
});

it('stores only the hash of an issued token', function (): void {
    // Belirteç fikstürden değil, üretim yolundan (MonitorLifecycle) üretilir ve saklanan değer ondan okunur.
    $token = app(MonitorLifecycle::class)->issueHeartbeatToken($this->monitor);
    $stored = $this->monitor->fresh();

    expect($stored->heartbeat_token_hash)->toBe(hash('sha256', $token))->and(strlen($stored->heartbeat_token_hash))->toBe(64)
        ->and(json_encode($stored->getAttributes()))->not->toContain($token)
        ->and(app(HeartbeatService::class)->ping($token))->toBeTrue()
        ->and(app(HeartbeatService::class)->ping('not-the-token'))->toBeFalse();
});
