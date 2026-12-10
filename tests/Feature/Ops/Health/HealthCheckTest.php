<?php

use App\Models\Ops\BackupRun;
use App\Models\Ops\HealthCheckResult;
use App\Services\Licensing\SigningKeyManager;
use App\Services\Ops\Backup\BackupStatus;
use App\Services\Ops\Backup\BackupTrigger;
use App\Services\Ops\Backup\BackupType;
use App\Services\Ops\Health\Checks\BackupCheck;
use App\Services\Ops\Health\Checks\CacheCheck;
use App\Services\Ops\Health\Checks\DatabaseCheck;
use App\Services\Ops\Health\Checks\DiskSpaceCheck;
use App\Services\Ops\Health\Checks\MailCheck;
use App\Services\Ops\Health\Checks\MigrationsCheck;
use App\Services\Ops\Health\Checks\QueueCheck;
use App\Services\Ops\Health\Checks\ReverbCheck;
use App\Services\Ops\Health\Checks\SchedulerCheck;
use App\Services\Ops\Health\Checks\SearchCheck;
use App\Services\Ops\Health\Checks\SigningKeyFilesCheck;
use App\Services\Ops\Health\Checks\SigningKeysCheck;
use App\Services\Ops\Health\Checks\StorageCheck;
use App\Services\Ops\Health\HealthCheck;
use App\Services\Ops\Health\HealthCheckKey;
use App\Services\Ops\Health\HealthResult;
use App\Services\Ops\Health\HealthRunner;
use App\Services\Ops\Health\HealthStatus;
use App\Services\Ops\Health\HealthSummary;
use App\Services\Ops\Health\SchedulerHeartbeat;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\Support\OpsMigrations;

afterEach(fn () => Carbon::setTestNow());

it('runs every check and covers every check key exactly once', function () {
    $keys = array_map(fn (HealthCheck $check) => $check->key(), app(HealthRunner::class)->checks());

    expect($keys)->toHaveCount(count(HealthCheckKey::cases()))
        ->and(collect($keys)->map->value->unique())->toHaveCount(count(HealthCheckKey::cases()));
});

it('reports a healthy database with its latency', function () {
    $result = app(DatabaseCheck::class)->run();

    expect($result->status)->toBe(HealthStatus::Ok)->and($result->metrics)->toHaveKey('latency_ms');
});

it('flags pending migrations as critical', function () {
    expect(app(MigrationsCheck::class)->run()->status)->toBe(HealthStatus::Ok);

    OpsMigrations::forgetLastSchemaMigration();

    $result = app(MigrationsCheck::class)->run();

    expect($result->status)->toBe(HealthStatus::Critical)->and($result->messageCode)->toBe('pending')->and($result->metrics['pending'])->toBe(1);
});

it('measures queue lag from the oldest waiting job and recent failures', function () {
    config(['queue.default' => 'database', 'queue.connections.database.driver' => 'database']);

    expect(app(QueueCheck::class)->run()->status)->toBe(HealthStatus::Ok);

    $insert = fn (int $ageSeconds) => DB::table('jobs')->insert(['queue' => 'default', 'payload' => '{}', 'attempts' => 0, 'available_at' => now()->subSeconds($ageSeconds)->getTimestamp(), 'created_at' => now()->getTimestamp()]);

    $insert(10);
    expect(app(QueueCheck::class)->run()->status)->toBe(HealthStatus::Ok);

    $insert(200);
    expect(app(QueueCheck::class)->run()->status)->toBe(HealthStatus::Warning);

    $insert(900);
    $result = app(QueueCheck::class)->run();
    expect($result->status)->toBe(HealthStatus::Critical)->and($result->messageCode)->toBe('backlog')->and($result->metrics['pending'])->toBe(3);
});

it('is not applicable for a synchronous queue', function () {
    config(['queue.default' => 'sync']);

    expect(app(QueueCheck::class)->run()->status)->toBe(HealthStatus::Unknown);
});

it('judges scheduler liveness by the last scheduled heartbeat', function () {
    Carbon::setTestNow('2026-12-03 12:00:00');
    $heartbeat = app(SchedulerHeartbeat::class);

    expect(app(SchedulerCheck::class)->run()->messageCode)->toBe('never_ran');

    $heartbeat->beat();
    expect(app(SchedulerCheck::class)->run()->status)->toBe(HealthStatus::Ok);

    Carbon::setTestNow('2026-12-03 12:02:30');
    expect(app(SchedulerCheck::class)->run()->status)->toBe(HealthStatus::Warning);

    Carbon::setTestNow('2026-12-03 12:04:00');
    expect(app(SchedulerCheck::class)->run()->status)->toBe(HealthStatus::Critical);
});

it('writes the scheduler heartbeat only for scheduled runs', function () {
    $this->artisan('ops:health --fail-on=never')->assertSuccessful();
    expect(app(SchedulerHeartbeat::class)->lastBeat())->toBeNull();

    $this->artisan('ops:health --scheduled --fail-on=never')->assertSuccessful();
    expect(app(SchedulerHeartbeat::class)->lastBeat())->not->toBeNull();
});

it('round-trips the cache and storage', function () {
    expect(app(CacheCheck::class)->run()->status)->toBe(HealthStatus::Ok)
        ->and(app(StorageCheck::class)->run()->status)->toBe(HealthStatus::Ok);
});

it('reads free disk percentage and applies the thresholds', function () {
    $result = app(DiskSpaceCheck::class)->run();

    $free = $result->metrics['free_percent'];
    $expected = match (true) {
        $free < 5.0 => HealthStatus::Critical,
        $free < 15.0 => HealthStatus::Warning,
        default => HealthStatus::Ok,
    };

    // Durum, ölçülen en düşük boş yüzdeden eşiklere göre türetilmelidir (%5 kritik, %15 uyarı).
    expect($free)->toBeFloat()
        ->and($free)->toBe(min(array_filter([$result->metrics['application_free_percent'], $result->metrics['backup_free_percent']], fn (?float $value): bool => $value !== null)))
        ->and($result->status)->toBe($expected);
});

it('is not applicable for reverb and search unless they are the configured drivers', function () {
    config(['broadcasting.default' => 'null', 'scout.driver' => 'database']);

    expect(app(ReverbCheck::class)->run()->status)->toBe(HealthStatus::Unknown)
        ->and(app(SearchCheck::class)->run()->status)->toBe(HealthStatus::Unknown);
});

it('detects an unreachable reverb server and a healthy one', function () {
    $server = stream_socket_server('tcp://127.0.0.1:0', $code, $message);
    $port = (int) substr(stream_socket_get_name($server, false), strrpos(stream_socket_get_name($server, false), ':') + 1);

    config(['broadcasting.default' => 'reverb', 'reverb.servers.reverb.host' => '127.0.0.1', 'reverb.servers.reverb.port' => $port]);
    expect(app(ReverbCheck::class)->run()->status)->toBe(HealthStatus::Ok);

    fclose($server);
    expect(app(ReverbCheck::class)->run()->status)->toBe(HealthStatus::Critical);
});

it('pings meilisearch only when it is the scout driver', function () {
    config(['scout.driver' => 'meilisearch', 'scout.meilisearch.host' => 'http://search.test']);

    Http::fakeSequence('search.test/health')->push(['status' => 'available'])->push(['status' => 'down'], 503);

    expect(app(SearchCheck::class)->run()->status)->toBe(HealthStatus::Ok)
        ->and(app(SearchCheck::class)->run()->status)->toBe(HealthStatus::Critical);
});

it('validates mail configuration without sending anything', function () {
    Notification::fake();
    config(['mail.default' => 'smtp', 'mail.mailers.smtp.transport' => 'smtp', 'mail.mailers.smtp.host' => 'smtp.example.test', 'mail.from.address' => 'noreply@example.test']);
    expect(app(MailCheck::class)->run()->status)->toBe(HealthStatus::Ok);

    config(['mail.mailers.smtp.host' => '']);
    expect(app(MailCheck::class)->run()->messageCode)->toBe('smtp_host_missing');

    config(['mail.default' => 'log', 'mail.mailers.log.transport' => 'log']);
    expect(app(MailCheck::class)->run()->status)->toBe(HealthStatus::Ok);

    app()->detectEnvironment(fn () => 'production');
    expect(app(MailCheck::class)->run()->messageCode)->toBe('not_delivering');
});

it('requires an active signing key and reminds about rotation after a year', function () {
    expect(app(SigningKeysCheck::class)->run()->messageCode)->toBe('no_active_key');

    $keys = app(SigningKeyManager::class);
    config(['licensing.signing.keys_directory' => sys_get_temp_dir().'/ops-health-keys-'.bin2hex(random_bytes(4)), 'licensing.signing.bits' => 2048]);
    $key = $keys->generate('k1', 2048);

    expect(app(SigningKeysCheck::class)->run()->status)->toBe(HealthStatus::Ok);

    $key->forceFill(['activated_at' => now()->subDays(400)])->save();
    expect(app(SigningKeysCheck::class)->run()->messageCode)->toBe('rotation_due');

    $directory = config('licensing.signing.keys_directory');
    app('files')->deleteDirectory($directory);
});

it('reports signing key file problems as codes without ever exposing paths or key material', function () {
    $directory = sys_get_temp_dir().'/ops-health-keys-'.bin2hex(random_bytes(4));
    config(['licensing.signing.keys_directory' => $directory]);
    $keys = app(SigningKeyManager::class);
    $keys->generate('k1', 2048);

    expect(app(SigningKeyFilesCheck::class)->run()->status)->toBe(HealthStatus::Ok);

    chmod($directory.'/k1.pem', 0644);
    $loose = app(SigningKeyFilesCheck::class)->run();
    expect($loose->status)->toBe(HealthStatus::Warning)->and($loose->messageCode)->toBe('permissions_loose');

    unlink($directory.'/k1.pem');
    $missing = app(SigningKeyFilesCheck::class)->run();
    expect($missing->status)->toBe(HealthStatus::Critical)->and($missing->messageCode)->toBe('file_missing')
        ->and(json_encode($missing->metrics))->not->toContain($directory)->not->toContain('PRIVATE');

    app('files')->deleteDirectory($directory);
});

it('judges backup freshness and verification age', function () {
    Carbon::setTestNow('2026-12-03 12:00:00');
    $make = fn (string $started, BackupStatus $status, ?string $verified = null) => BackupRun::query()->create([
        'type' => BackupType::Database, 'trigger' => BackupTrigger::Schedule, 'status' => $status,
        'file_name' => 'db-x.sql.gz', 'started_at' => $started, 'verified_at' => $verified,
    ]);

    expect(app(BackupCheck::class)->run()->messageCode)->toBe('none');

    $make('2026-12-03 02:00:00', BackupStatus::Succeeded);
    expect(app(BackupCheck::class)->run()->messageCode)->toBe('unverified');

    $make('2026-12-03 03:00:00', BackupStatus::Verified, '2026-12-03 04:00:00');
    expect(app(BackupCheck::class)->run()->status)->toBe(HealthStatus::Ok);

    Carbon::setTestNow('2026-12-05 12:00:00');
    expect(app(BackupCheck::class)->run()->status)->toBe(HealthStatus::Warning);

    Carbon::setTestNow('2026-12-07 12:00:00');
    expect(app(BackupCheck::class)->run()->status)->toBe(HealthStatus::Critical);
});

it('treats a failed last verification as critical', function () {
    BackupRun::query()->create(['type' => BackupType::Database, 'trigger' => BackupTrigger::Schedule, 'status' => BackupStatus::VerifyFailed, 'file_name' => 'db-y.sql.gz', 'started_at' => now()]);

    expect(app(BackupCheck::class)->run()->messageCode)->toBe('verify_failed');
});

it('isolates a throwing check as critical check_failed without affecting the others', function () {
    $this->app->bind(CacheCheck::class, fn () => new class implements HealthCheck
    {
        public function key(): HealthCheckKey
        {
            return HealthCheckKey::Cache;
        }

        public function run(): HealthResult
        {
            throw new RuntimeException('secret detail /etc/passwd');
        }
    });

    $results = app(HealthRunner::class)->run();

    expect($results['cache']->status)->toBe(HealthStatus::Critical)
        ->and($results['cache']->message_code)->toBe('check_failed')
        ->and(json_encode($results['cache']->getAttributes()))->not->toContain('passwd')
        ->and($results['database']->status)->toBe(HealthStatus::Ok)
        ->and($results)->toHaveCount(count(HealthCheckKey::cases()));
});

it('stores one row per check per run and summarizes the worst status', function () {
    $runner = app(HealthRunner::class);
    $runner->run();
    $runner->run();

    expect(HealthCheckResult::query()->count())->toBe(2 * count(HealthCheckKey::cases()))
        ->and($runner->latest())->toHaveCount(count(HealthCheckKey::cases()))
        ->and($runner->summarize($runner->latest())->overall)->toBe(
            $runner->latest()->contains(fn ($result): bool => $result->status === HealthStatus::Critical) ? HealthStatus::Critical
                : ($runner->latest()->contains(fn ($result): bool => $result->status === HealthStatus::Warning) ? HealthStatus::Warning : HealthStatus::Ok),
        );
});

it('summarizes the worst status of a set of statuses', function (array $statuses, HealthStatus $overall) {
    expect(HealthSummary::fromStatuses(collect($statuses))->overall)->toBe($overall);
})->with([
    'critical beats warning and ok' => [[HealthStatus::Ok, HealthStatus::Warning, HealthStatus::Critical], HealthStatus::Critical],
    'warning beats ok' => [[HealthStatus::Ok, HealthStatus::Warning], HealthStatus::Warning],
    'unknown next to ok stays ok' => [[HealthStatus::Ok, HealthStatus::Unknown], HealthStatus::Ok],
    'all unknown is unknown' => [[HealthStatus::Unknown, HealthStatus::Unknown], HealthStatus::Unknown],
]);

it('prunes results older than the retention window', function () {
    HealthCheckResult::query()->create(['check_key' => HealthCheckKey::Cache, 'status' => HealthStatus::Ok, 'message_code' => 'ok', 'checked_at' => now()->subDays(15)]);
    HealthCheckResult::query()->create(['check_key' => HealthCheckKey::Cache, 'status' => HealthStatus::Ok, 'message_code' => 'ok', 'checked_at' => now()->subDays(2)]);

    $this->artisan('model:prune', ['--model' => [HealthCheckResult::class]])->assertSuccessful();

    expect(HealthCheckResult::query()->count())->toBe(1);
});

it('turns the measured free disk percentage into status at the threshold boundaries', function (float $free, HealthStatus $expected) {
    $check = new DiskSpaceCheck(fn (string $path): float => $free);

    expect($check->run()->status)->toBe($expected);
})->with([
    'exactly 15 is healthy' => [15.0, HealthStatus::Ok],
    'just under 15 warns' => [14.9, HealthStatus::Warning],
    'exactly 5 only warns' => [5.0, HealthStatus::Warning],
    'just under 5 is critical' => [4.9, HealthStatus::Critical],
]);
