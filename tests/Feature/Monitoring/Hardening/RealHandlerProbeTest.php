<?php

use App\Enums\Monitoring\ProbeFailure;
use App\Enums\Monitoring\ProbeOutcome;
use App\Services\Monitoring\Probe\ExpectedStatus;
use App\Services\Monitoring\Probe\ProbeRunner;
use App\Services\Monitoring\Probe\ProbeTarget;
use App\Services\Monitoring\Probe\SsrfGuard;
use App\Support\Monitoring\Thresholds;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Monitoring\Engine\EngineFixtures;

require_once __DIR__.'/../Engine/EngineFixtures.php';

/*
| Bu testler `Http::fake` KULLANMAZ: gerçek Guzzle/cURL işleyicisi yerel bir sahte sunucuya bağlanır. Böylece
| `stream` + `curl` seçenek çakışması (tüm denetimlerin sessizce başarısız olması) ve IP sabitleme (DNS sorgusu
| olmadan, doğrulanan IP'ye bağlanma) gerçek işleyicide kanıtlanır. Sunucu adı hiçbir DNS'te çözülmez.
*/

const PIN_HOST = 'pinned.example.test';

// Gerçek işleyici yerel sahte sunucuya bağlanır; kazara ağ çağrılarını yasaklayan genel kural bu dosya için kapatılır.
beforeEach(fn () => Http::allowStrayRequests());

beforeAll(function (): void {
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int) substr((string) stream_socket_get_name($socket, false), strlen('127.0.0.1:'));
    fclose($socket);

    $GLOBALS['probe_server_port'] = $port;
    $GLOBALS['probe_server'] = proc_open(
        [PHP_BINARY, '-S', '127.0.0.1:'.$port, dirname(__DIR__, 3).'/Support/probe-server-router.php'],
        [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']],
        $GLOBALS['probe_server_pipes'],
    );

    for ($attempt = 0; $attempt < 50; $attempt++) {
        if (@fsockopen('127.0.0.1', $port, $errno, $error, 0.1) !== false) {
            return;
        }

        usleep(100_000);
    }
});

afterAll(function (): void {
    if (is_resource($GLOBALS['probe_server'] ?? null)) {
        proc_terminate($GLOBALS['probe_server']);
        proc_close($GLOBALS['probe_server']);
    }
});

beforeEach(function (): void {
    EngineFixtures::fakeDns([PIN_HOST => ['127.0.0.1']]);
    EngineFixtures::fakeCertificate(null);
    config(['monitoring.allow_private_targets' => true]);
    $this->runner = app(ProbeRunner::class);
});

function pinnedTarget(string $path, array $overrides = []): ProbeTarget
{
    return new ProbeTarget(...[
        'url' => 'http://'.PIN_HOST.':'.$GLOBALS['probe_server_port'].$path,
        'scheme' => 'http',
        'host' => PIN_HOST,
        'expectedStatus' => ExpectedStatus::parse('200-299'),
        ...$overrides,
    ]);
}

it('probes through the real cURL handler (no stream/curl option conflict)', function (): void {
    $result = $this->runner->run(pinnedTarget('/up'), new Thresholds);

    expect($result->failure)->toBeNull()
        ->and($result->outcome)->toBe(ProbeOutcome::Ok)
        ->and($result->httpStatus)->toBe(200);
});

it('pins the connection to the validated address instead of resolving the host name again', function (): void {
    // Kontrol: sabitleme olmadan aynı ad gerçek DNS'te çözülemez.
    expect(fn () => Http::connectTimeout(3)->timeout(3)->get(pinnedTarget('/up')->url))->toThrow(ConnectionException::class);

    $result = $this->runner->run(pinnedTarget('/up'), new Thresholds);

    expect($result->outcome)->toBe(ProbeOutcome::Ok)
        ->and($result->resolvedIp)->toBe('127.0.0.1')
        ->and($result->connectMs)->toBeInt();
});

it('checks the keyword with the real handler', function (): void {
    $found = $this->runner->run(pinnedTarget('/up', ['keyword' => 'nominal']), new Thresholds);
    $missing = $this->runner->run(pinnedTarget('/up', ['keyword' => 'absent']), new Thresholds);

    expect($found->outcome)->toBe(ProbeOutcome::Ok)
        ->and($missing->failure)->toBe(ProbeFailure::Keyword);
});

it('keeps memory bounded: a body over the limit is reported as too large with the real handler', function (): void {
    $result = $this->runner->run(pinnedTarget('/big', ['keyword' => 'needle']), new Thresholds);

    expect($result->failure)->toBe(ProbeFailure::BodyTooLarge);
});

it('refuses private targets when the ssrf escape hatch is closed', function (): void {
    config(['monitoring.allow_private_targets' => false]);

    expect($this->runner->run(pinnedTarget('/up'), new Thresholds)->failure)->toBe(ProbeFailure::BlockedTarget);
});

it('allows private targets only in local and testing environments', function (string $environment, bool $allowed): void {
    config(['monitoring.allow_private_targets' => true]);
    app()['env'] = $environment;

    expect(app(SsrfGuard::class)->allowPrivate())->toBe($allowed);
})->with([['local', true], ['testing', true], ['staging', false], ['production', false]]);

it('builds the user agent from the configurable template', function (): void {
    config(['app.name' => 'Acme Panel', 'monitoring.user_agent_template' => '{app}-probe/2.0']);

    $reflection = new ReflectionMethod(ProbeRunner::class, 'userAgent');

    expect($reflection->invoke($this->runner))->toBe('acme-panel-probe/2.0');
});
