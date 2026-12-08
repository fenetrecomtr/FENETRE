<?php

use App\Models\Ops\Deployment;
use App\Services\Ops\Deploy\DeploymentStatus;
use Tests\Support\OpsDeployFixtures;

afterEach(function () {
    if (isset($this->work)) {
        OpsDeployFixtures::cleanup($this->work);
    }
});

const OPS_RELEASE_A = 'release-20261201000000';
const OPS_RELEASE_B = 'release-20261202000000';
const OPS_RELEASE_C = 'release-20261203000000';

/** @param  array<string, mixed>  $attributes */
function opsDeployCreateRecord(array $attributes): Deployment
{
    return Deployment::query()->create([
        'version' => '1.0.0',
        'started_at' => now(),
        ...$attributes,
    ]);
}

it('rolls the live release back to the previous one and marks its record', function () {
    $this->work = OpsDeployFixtures::releaseRoot([OPS_RELEASE_A, OPS_RELEASE_B, OPS_RELEASE_C]);
    opsDeployCreateRecord(['release_directory' => OPS_RELEASE_C, 'status' => DeploymentStatus::Succeeded]);

    $this->artisan('ops:deploy:rollback', ['--root' => $this->work, '--force' => true])->assertSuccessful();

    expect(basename(readlink($this->work.'/current')))->toBe(OPS_RELEASE_B)
        ->and(Deployment::query()->where('release_directory', OPS_RELEASE_C)->first()->status)->toBe(DeploymentStatus::RolledBack)
        // Sürüm dizinleri silinmez: yeniden ileri alınabilir.
        ->and(is_dir($this->work.'/releases/'.OPS_RELEASE_C))->toBeTrue();
});

it('rolls back to an explicitly chosen release', function () {
    $this->work = OpsDeployFixtures::releaseRoot([OPS_RELEASE_A, OPS_RELEASE_B, OPS_RELEASE_C]);

    $this->artisan('ops:deploy:rollback', ['--root' => $this->work, '--to' => OPS_RELEASE_A, '--force' => true])->assertSuccessful();

    expect(basename(readlink($this->work.'/current')))->toBe(OPS_RELEASE_A);
});

it('changes nothing on a dry run', function () {
    $this->work = OpsDeployFixtures::releaseRoot([OPS_RELEASE_A, OPS_RELEASE_B]);

    $this->artisan('ops:deploy:rollback', ['--root' => $this->work, '--dry-run' => true])->assertSuccessful();

    expect(basename(readlink($this->work.'/current')))->toBe(OPS_RELEASE_B);
});

it('refuses impossible rollbacks', function (array $releases, array $options) {
    $this->work = OpsDeployFixtures::releaseRoot($releases);

    $this->artisan('ops:deploy:rollback', ['--root' => $this->work, '--force' => true, ...$options])->assertFailed();

    expect(basename(readlink($this->work.'/current')))->toBe(end($releases));
})->with([
    'no older release' => [[OPS_RELEASE_A], []],
    'target is live' => [[OPS_RELEASE_A, OPS_RELEASE_B], ['--to' => OPS_RELEASE_B]],
    'target missing' => [[OPS_RELEASE_A, OPS_RELEASE_B], ['--to' => OPS_RELEASE_C]],
    'target is not a release name' => [[OPS_RELEASE_A, OPS_RELEASE_B], ['--to' => '../etc']],
]);

it('lists releases and deployment history', function () {
    $this->work = OpsDeployFixtures::releaseRoot([OPS_RELEASE_A, OPS_RELEASE_B]);
    opsDeployCreateRecord(['release_directory' => OPS_RELEASE_B, 'version' => '9.9.9', 'status' => DeploymentStatus::Succeeded]);

    $this->artisan('ops:deploy:status', ['--root' => $this->work])
        ->expectsOutputToContain(OPS_RELEASE_B)
        ->expectsOutputToContain('9.9.9')
        ->assertSuccessful();
});

it('records the deployment lifecycle with state machine checks', function () {
    $release = OPS_RELEASE_A;

    $this->artisan('ops:deploy:record', ['--status' => 'started', '--release' => $release, '--release-version' => '1.2.3', '--sha' => str_repeat('a', 40)])->assertSuccessful();
    $this->artisan('ops:deploy:record', ['--status' => 'started', '--release' => $release, '--release-version' => '1.2.3'])->assertFailed();
    $this->artisan('ops:deploy:record', ['--status' => 'succeeded', '--release' => $release, '--migrations' => 3])->assertSuccessful();

    $deployment = Deployment::query()->where('release_directory', $release)->firstOrFail();
    expect($deployment->status)->toBe(DeploymentStatus::Succeeded)
        ->and($deployment->migrations_ran)->toBe(3)
        ->and($deployment->finished_at)->not->toBeNull()
        ->and($deployment->public_id)->toHaveLength(26);

    // Geçersiz geçiş: başarılı bir dağıtım yeniden "failed" olamaz.
    $this->artisan('ops:deploy:record', ['--status' => 'failed', '--release' => $release])->assertFailed();
    $this->artisan('ops:deploy:record', ['--status' => 'rolled_back', '--release' => $release])->assertSuccessful();
    $this->artisan('ops:deploy:record', ['--status' => 'succeeded', '--release' => $release])->assertFailed();
});

it('links a new deployment to the previous successful one and stores the failure stage', function () {
    $this->artisan('ops:deploy:record', ['--status' => 'started', '--release' => OPS_RELEASE_A, '--release-version' => '1.0.0'])->assertSuccessful();
    $this->artisan('ops:deploy:record', ['--status' => 'succeeded', '--release' => OPS_RELEASE_A])->assertSuccessful();
    $this->artisan('ops:deploy:record', ['--status' => 'started', '--release' => OPS_RELEASE_B, '--release-version' => '1.1.0'])->assertSuccessful();
    $this->artisan('ops:deploy:record', ['--status' => 'failed', '--release' => OPS_RELEASE_B, '--failure-stage' => 'migrate'])->assertSuccessful();

    $failed = Deployment::query()->where('release_directory', OPS_RELEASE_B)->firstOrFail();

    expect($failed->previous->release_directory)->toBe(OPS_RELEASE_A)
        ->and($failed->failure_stage)->toBe('migrate')
        ->and($failed->status)->toBe(DeploymentStatus::Failed);
});

it('rejects invalid status values, release names and missing versions', function () {
    $this->artisan('ops:deploy:record', ['--status' => 'bogus', '--release' => OPS_RELEASE_A])->assertExitCode(2);
    $this->artisan('ops:deploy:record', ['--status' => 'started', '--release' => '../x', '--release-version' => '1'])->assertFailed();
    $this->artisan('ops:deploy:record', ['--status' => 'started', '--release' => OPS_RELEASE_A])->assertFailed();
    $this->artisan('ops:deploy:record', ['--status' => 'succeeded', '--release' => OPS_RELEASE_A])->assertFailed();
});
