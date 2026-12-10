<?php

use App\Filament\Resources\Ops\BackupRuns\BackupRunResource;
use App\Filament\Resources\Ops\BackupRuns\Pages\ListBackupRuns;
use App\Jobs\Ops\RunBackupJob;
use App\Jobs\Ops\VerifyBackupJob;
use App\Models\Ops\BackupRun;
use App\Models\User;
use App\Services\Ops\Backup\BackupService;
use App\Services\Ops\Backup\BackupStatus;
use App\Services\Ops\Backup\BackupTrigger;
use App\Services\Ops\Backup\BackupType;
use App\Services\Ops\Backup\RestoreVerifier;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

require_once __DIR__.'/BackupHelpers.php';

beforeEach(function () {
    $this->directory = useIsolatedBackupDisk();
    RateLimiter::clear('ops-backup-manual');
});

afterEach(function () {
    removeBackupDisk($this->directory);
});

function makeRun(array $attributes = []): BackupRun
{
    return BackupRun::query()->create([
        'type' => BackupType::Database, 'trigger' => BackupTrigger::Schedule, 'status' => BackupStatus::Succeeded,
        'file_name' => 'db-20261203-021000.sql.gz', 'size_bytes' => 2048, 'sha256' => str_repeat('b', 64), 'started_at' => now(),
        ...$attributes,
    ]);
}

it('is read only: no create, edit, delete or download surface', function () {
    $this->actingAs(User::factory()->owner()->create());

    expect(BackupRunResource::canCreate())->toBeFalse()
        ->and(array_keys(BackupRunResource::getPages()))->toBe(['index']);

    $actions = collect(['download', 'delete', 'edit'])->filter(fn (string $name) => Livewire::test(ListBackupRuns::class)->instance()->getTable()->getAction($name) !== null);

    expect($actions)->toBeEmpty();
});

it('lists runs for roles with backups.view and hides them from the rest', function () {
    $run = makeRun();

    $this->actingAs(User::factory()->admin()->create());
    Livewire::test(ListBackupRuns::class)->assertCanSeeTableRecords([$run]);

    foreach (['editor', 'support', 'viewer'] as $role) {
        auth()->logout();
        $this->actingAs(User::factory()->{$role}()->create());
        $this->get('/admin/system/backups')->assertForbidden();
    }
});

it('filters by type and status', function () {
    $this->actingAs(User::factory()->owner()->create());
    $database = makeRun();
    $failed = makeRun(['type' => BackupType::Files, 'status' => BackupStatus::Failed, 'file_name' => null, 'error_message' => 'dump_failed']);

    Livewire::test(ListBackupRuns::class)
        ->filterTable('type', BackupType::Files->value)->assertCanSeeTableRecords([$failed])->assertCanNotSeeTableRecords([$database])
        ->removeTableFilter('type')
        ->filterTable('status', BackupStatus::Succeeded->value)->assertCanSeeTableRecords([$database])->assertCanNotSeeTableRecords([$failed]);
});

it('lets only the owner run a backup, and requires the sudo password', function () {
    Queue::fake();
    $this->actingAs(User::factory()->admin()->create());
    Livewire::test(ListBackupRuns::class)->assertActionHidden('runBackup');

    auth()->logout();
    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(ListBackupRuns::class)
        ->assertActionVisible('runBackup')
        ->callAction('runBackup', ['scope' => 'database', 'sudo_password' => 'wrong-password']);

    Queue::assertNothingPushed();
    expect(BackupRun::query()->count())->toBe(0);
});

it('queues a backup after sudo confirmation instead of running it inside the web request', function () {
    Queue::fake();
    $this->actingAs($user = User::factory()->owner()->create());

    Livewire::test(ListBackupRuns::class)
        ->callAction('runBackup', ['scope' => 'database', 'sudo_password' => 'password'])
        ->assertNotified(__('ops_panel.backups.run.queued'));

    Queue::assertPushed(RunBackupJob::class, fn (RunBackupJob $job): bool => $job->scope === 'database' && $job->actorId === $user->id
        && $job->connection === 'ops_long' && $job->queue === 'ops');
    expect(BackupRun::query()->count())->toBe(0);
});

it('runs the queued backup job, records the run and notifies the requester', function () {
    $this->actingAs($user = User::factory()->owner()->create());

    (new RunBackupJob('files', $user->id))->handle(app(BackupService::class));

    $run = BackupRun::query()->sole();

    expect($run->status)->toBe(BackupStatus::Succeeded)
        ->and($run->trigger)->toBe(BackupTrigger::Manual)
        ->and($run->created_by)->toBe($user->id)
        ->and($user->notifications()->count())->toBe(1);

    Livewire::test(ListBackupRuns::class)->assertCanSeeTableRecords([$run]);
});

it('tells the requester when a queued backup cannot start or dies unexpectedly', function () {
    $this->actingAs($user = User::factory()->owner()->create());
    $lock = Cache::lock('ops-backup', 60);
    $lock->get();

    (new RunBackupJob('files', $user->id))->handle(app(BackupService::class));
    (new RunBackupJob('files', $user->id))->failed(new RuntimeException('killed'));
    $lock->release();

    expect(BackupRun::query()->count())->toBe(0)
        ->and($user->notifications()->count())->toBe(2);
});

it('rate limits manual backups to one per ten minutes', function () {
    Queue::fake();
    $this->actingAs(User::factory()->owner()->create());
    withSudo();

    $component = Livewire::test(ListBackupRuns::class)->callAction('runBackup', ['scope' => 'files']);
    $component->callAction('runBackup', ['scope' => 'files']);

    Queue::assertPushed(RunBackupJob::class, 1);
});

it('offers the verify row action only for backups that still have a file', function () {
    $this->actingAs(User::factory()->owner()->create());
    $run = makeRun();

    Livewire::test(ListBackupRuns::class)->assertTableActionVisible('verify', $run);

    $noFile = makeRun(['status' => BackupStatus::Pruned]);
    Livewire::test(ListBackupRuns::class)->assertTableActionHidden('verify', $noFile);
});

it('queues verification only after sudo confirmation and at most once a minute', function () {
    Queue::fake();
    RateLimiter::clear('ops-backup-verify-manual');
    $this->actingAs($user = User::factory()->owner()->create());
    $run = makeRun();

    Livewire::test(ListBackupRuns::class)->callTableAction('verify', $run, ['sudo_password' => 'wrong-password']);
    Queue::assertNothingPushed();

    Livewire::test(ListBackupRuns::class)
        ->callTableAction('verify', $run, ['sudo_password' => 'password'])
        ->callTableAction('verify', $run); // sudo penceresi açık: parola alanı artık yok

    Queue::assertPushed(VerifyBackupJob::class, 1);
    Queue::assertPushed(VerifyBackupJob::class, fn (VerifyBackupJob $job): bool => $job->runId === $run->id && $job->actorId === $user->id && $job->queue === 'ops');
});

it('reports a concurrent verification to the requester without touching the backup record', function () {
    $this->actingAs($user = User::factory()->owner()->create());
    $run = makeRun();
    $lock = Cache::lock('ops-backup-verify', 60);
    $lock->get();

    (new VerifyBackupJob($run->id, $user->id))->handle(app(RestoreVerifier::class));
    $lock->release();

    expect($run->fresh()->status)->toBe(BackupStatus::Succeeded)
        ->and($user->notifications()->count())->toBe(1);
});

it('shows a failed run reason and check results in the details, escaped and without paths', function () {
    $this->actingAs(User::factory()->owner()->create());
    $run = makeRun(['status' => BackupStatus::VerifyFailed, 'error_message' => 'checksum_mismatch', 'verify_summary' => ['checks' => ['checksum' => false], 'mismatches' => ['rows:<script>x</script>:1!=2..3']]]);

    Livewire::test(ListBackupRuns::class)->assertTableActionExists('details', null, $run);

    $html = BackupRunResource::detailsHtml($run);

    expect($html)->toContain(e(__('ops_panel.backups.errors.checksum_mismatch')))
        ->and($html)->toContain(e(__('ops_panel.backups.check_failed')))
        ->and($html)->not->toContain('<script>')
        ->and($html)->not->toContain($this->directory);
});
