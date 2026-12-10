<?php

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\Users\MfaResetNotice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Spatie\Activitylog\Models\Activity;

it('grants the owner role back to a deactivated, locked and deleted account and clears its sessions', function () {
    $user = User::factory()->editor()->create(['is_active' => false, 'locked_until' => now()->addDay(), 'failed_login_count' => 12]);
    DB::table('sessions')->insert(['id' => 'eski', 'user_id' => $user->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'test', 'payload' => '', 'last_activity' => time()]);
    $user->delete();

    $this->artisan('user:owner-grant', ['email' => mb_strtoupper($user->email)])->assertSuccessful();

    $user = User::withTrashed()->findOrFail($user->id);

    expect($user->role)->toBe(UserRole::Owner)
        ->and($user->is_active)->toBeTrue()
        ->and($user->trashed())->toBeFalse()
        ->and($user->isLocked())->toBeFalse()
        ->and($user->failed_login_count)->toBe(0)
        ->and(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0);

    $entry = Activity::query()->where('log_name', 'security')->where('description', 'owner_granted')->firstOrFail();

    expect($entry->causer_id)->toBeNull()->and($entry->getProperty('source'))->toBe('cli');
});

it('fails for an unknown account', function () {
    $this->artisan('user:owner-grant', ['email' => 'yok@example.com'])->assertFailed();
});

it('resets the MFA of the only owner through the command', function () {
    $owner = User::factory()->owner()->create(['app_authentication_secret' => 'GEZDGNBVGY3TQOJQ', 'app_authentication_recovery_codes' => ['a']]);

    $this->artisan('user:mfa-reset', ['email' => $owner->email])->assertSuccessful();

    expect($owner->refresh()->hasMfaEnabled())->toBeFalse()->and($owner->app_authentication_recovery_codes)->toBeNull()
        ->and(Activity::query()->where('description', 'mfa_reset')->exists())->toBeTrue();
});

it('renews the remember token and notifies the account owner when resetting MFA', function () {
    Notification::fake();
    $owner = User::factory()->owner()->create(['app_authentication_secret' => 'GEZDGNBVGY3TQOJQ', 'remember_token' => 'eski-belirtec']);

    $this->artisan('user:mfa-reset', ['email' => $owner->email])->assertSuccessful();

    expect($owner->refresh()->remember_token)->not->toBe('eski-belirtec');
    Notification::assertSentTo($owner, MfaResetNotice::class);
});

it('refuses to prune when a retention period is configured below the minimum', function () {
    config(['security.activity.retention_days.default' => 0, 'security.login_attempts_retention_days' => 0]);

    $this->artisan('activity:prune')->assertFailed();
    $this->artisan('security:prune')->assertFailed();
});
