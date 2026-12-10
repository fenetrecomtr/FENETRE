<?php

use App\Models\Ops\BackupRun;
use App\Services\Ops\Backup\BackupException;
use App\Services\Ops\Backup\BackupRetentionService;
use App\Services\Ops\Backup\BackupStatus;
use App\Services\Ops\Backup\BackupTrigger;
use App\Services\Ops\Backup\BackupType;
use App\Services\Ops\Backup\RestoreVerifier;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

require_once __DIR__.'/BackupHelpers.php';

beforeEach(function () {
    $this->directory = useIsolatedBackupDisk();
    config(['ops.backup.retention' => ['daily' => 14, 'weekly' => 8, 'monthly' => 12]]);
    Carbon::setTestNow('2026-12-03 12:00:00');
    mkdir($this->directory, 0700, true);
});

afterEach(function () {
    Carbon::setTestNow();
    removeBackupDisk($this->directory);
});

/** Belirli bir zamanda alınmış, diskte dosyası bulunan yedek kaydı oluşturur. */
function backupAt(string $when, BackupStatus $status = BackupStatus::Succeeded, BackupType $type = BackupType::Database): BackupRun
{
    $startedAt = Carbon::parse($when);
    $name = $type->filePrefix().'-'.$startedAt->format('Ymd-His').'.sql.gz';
    $directory = (string) config('filesystems.disks.backups.root');
    file_put_contents($directory.'/'.$name, 'x');
    file_put_contents($directory.'/'.$name.'.manifest.json', '{}');

    return BackupRun::query()->create([
        'type' => $type, 'trigger' => BackupTrigger::Schedule, 'status' => $status,
        'file_name' => $name, 'sha256' => str_repeat('a', 64), 'started_at' => $startedAt,
    ]);
}

it('keeps the newest backup of each of the latest 14 days, 8 weeks and 12 months, and prunes the rest', function () {
    // 400 günlük günlük yedek: yalnız kademeli politikanın korudukları kalmalıdır.
    $runs = collect(range(0, 399))->map(fn (int $daysAgo) => backupAt(now()->subDays($daysAgo)->setTime(2, 10)->toDateTimeString()));

    $pruned = app(BackupRetentionService::class)->prune();

    $kept = BackupRun::query()->where('status', '!=', BackupStatus::Pruned)->get();
    $keptDays = $kept->map(fn (BackupRun $run) => $run->started_at->toDateString());

    // En yeni 14 gün eksiksiz korunur.
    foreach (range(0, 13) as $daysAgo) {
        expect($keptDays)->toContain(now()->subDays($daysAgo)->toDateString());
    }

    // Beklenen küme açıkça türetilir: 14 gün + son 8 ISO haftasının en yeni günü + son 12 ayın en yeni günü.
    $allDays = $runs->map(fn (BackupRun $run) => $run->started_at->copy())->sortByDesc(fn ($day) => $day->getTimestamp())->values();
    $newestOf = fn (string $format, int $limit) => $allDays->groupBy(fn ($day) => $day->format($format))->take($limit)->map(fn ($group) => $group->first()->toDateString());
    $expectedDays = $allDays->take(14)->map(fn ($day) => $day->toDateString())
        ->merge($newestOf('o-W', 8))->merge($newestOf('Y-m', 12))
        ->unique()->sort()->values()->all();

    expect($keptDays->unique()->sort()->values()->all())->toBe($expectedDays)
        ->and($kept->count())->toBe(count($expectedDays))
        ->and($pruned->count())->toBe(400 - $kept->count())
        ->and(BackupRun::query()->count())->toBe(400);

    foreach ($pruned as $run) {
        expect(file_exists($this->directory.'/'.$run->file_name))->toBeFalse()
            ->and($run->fresh()->status)->toBe(BackupStatus::Pruned);
    }

    foreach ($kept as $run) {
        expect(file_exists($this->directory.'/'.$run->file_name))->toBeTrue();
    }
});

it('keeps the newest backup of a day and prunes the older ones of the same day only when out of every window', function () {
    $morning = backupAt('2026-12-03 02:00:00');
    $noon = backupAt('2026-12-03 11:00:00');

    app(BackupRetentionService::class)->prune();

    expect($noon->fresh()->status)->toBe(BackupStatus::Succeeded)
        ->and($morning->fresh()->status)->toBe(BackupStatus::Pruned);
});

it('never prunes the latest successful backup or the latest verified backup', function () {
    config(['ops.backup.retention' => ['daily' => 1, 'weekly' => 0, 'monthly' => 0]]);

    $oldVerified = backupAt('2026-06-01 02:00:00', BackupStatus::Verified);
    $middle = backupAt('2026-09-01 02:00:00');
    $latest = backupAt('2026-12-02 02:00:00');

    app(BackupRetentionService::class)->prune();

    expect($latest->fresh()->status)->toBe(BackupStatus::Succeeded)
        ->and($oldVerified->fresh()->status)->toBe(BackupStatus::Verified)
        ->and($middle->fresh()->status)->toBe(BackupStatus::Pruned);
});

it('does not rely on a failed verification as the last restorable backup', function () {
    config(['ops.backup.retention' => ['daily' => 1, 'weekly' => 0, 'monthly' => 0]]);

    $good = backupAt('2026-11-01 02:00:00');
    $badLatest = backupAt('2026-12-02 02:00:00', BackupStatus::VerifyFailed);

    app(BackupRetentionService::class)->prune();

    expect($good->fresh()->status)->toBe(BackupStatus::Succeeded)->and($badLatest->fresh()->status)->toBe(BackupStatus::VerifyFailed);
});

it('applies the policy per type', function () {
    config(['ops.backup.retention' => ['daily' => 1, 'weekly' => 0, 'monthly' => 0]]);

    $db = backupAt('2026-12-02 02:00:00');
    $files = backupAt('2026-11-02 02:00:00', type: BackupType::Files);

    app(BackupRetentionService::class)->prune();

    expect($db->fresh()->status)->toBe(BackupStatus::Succeeded)->and($files->fresh()->status)->toBe(BackupStatus::Succeeded);
});

it('lists what it would remove without touching anything on a dry run', function () {
    config(['ops.backup.retention' => ['daily' => 1, 'weekly' => 0, 'monthly' => 0]]);
    backupAt('2026-12-02 02:00:00');
    $old = backupAt('2026-10-01 02:00:00');
    backupAt('2026-11-01 02:00:00');

    $this->artisan('ops:backup:prune --dry-run')->assertSuccessful();

    expect($old->fresh()->status)->toBe(BackupStatus::Succeeded)->and(file_exists($this->directory.'/'.$old->file_name))->toBeTrue();

    $this->artisan('ops:backup:prune')->assertSuccessful();

    expect($old->fresh()->status)->toBe(BackupStatus::Pruned)->and(file_exists($this->directory.'/'.$old->file_name))->toBeFalse();
});

it('never deletes a pruned row', function () {
    $run = backupAt('2026-10-01 02:00:00');
    backupAt('2026-12-02 02:00:00');
    config(['ops.backup.retention' => ['daily' => 1, 'weekly' => 0, 'monthly' => 0]]);

    app(BackupRetentionService::class)->prune();

    expect(BackupRun::query()->whereKey($run->id)->exists())->toBeTrue();
});

it('prefers a verified-intact backup over a failed-verification one as the bucket representative', function () {
    $good = backupAt('2026-12-02 02:00:00');
    backupAt('2026-12-02 14:00:00', BackupStatus::VerifyFailed);
    backupAt('2026-12-03 02:00:00');

    $pruned = app(BackupRetentionService::class)->prune(dryRun: true);

    expect($pruned->pluck('id')->all())->not->toContain($good->id);
});

it('refuses to prune while a verification holds the lock, leaving files and records untouched', function () {
    config(['ops.backup.retention' => ['daily' => 1, 'weekly' => 0, 'monthly' => 0]]);
    backupAt('2026-12-02 02:00:00');
    $old = backupAt('2026-10-01 02:00:00');

    $lock = Cache::lock(RestoreVerifier::LOCK, 60);
    expect($lock->get())->toBeTrue();

    expect(fn () => app(BackupRetentionService::class)->prune())->toThrow(BackupException::class, 'verify_in_progress')
        ->and($old->fresh()->status)->toBe(BackupStatus::Succeeded)
        ->and(is_file(config('filesystems.disks.backups.root').'/'.$old->file_name))->toBeTrue();

    $lock->release();
    expect(app(BackupRetentionService::class)->prune())->toHaveCount(1)->and($old->fresh()->status)->toBe(BackupStatus::Pruned);
});
