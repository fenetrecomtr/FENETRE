<?php

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\Users\MfaResetNotice;
use App\Services\Users\UserAdministration;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    config(['security.mfa_required_roles' => ['owner', 'admin']]);
});

function mfaUser(UserRole $role, bool $withMfa = false): User
{
    return User::factory()->state(['role' => $role] + ($withMfa ? ['app_authentication_secret' => 'GEZDGNBVGY3TQOJQ'] : []))->create();
}

it('sends owners and administrators without MFA to the setup screen', function (UserRole $role) {
    $this->actingAs(mfaUser($role));

    $this->get('/admin')->assertRedirect(Filament::getSetUpRequiredMultiFactorAuthenticationUrl());
    $this->get('/admin/customers')->assertRedirect(Filament::getSetUpRequiredMultiFactorAuthenticationUrl());
})->with([UserRole::Owner, UserRole::Admin]);

it('lets them in once MFA is set up', function (UserRole $role) {
    $this->actingAs(mfaUser($role, withMfa: true));

    $this->get('/admin')->assertSuccessful();
})->with([UserRole::Owner, UserRole::Admin]);

it('does not require MFA for the other roles by default', function (UserRole $role) {
    $this->actingAs(mfaUser($role));

    $this->get('/admin')->assertSuccessful();
})->with([UserRole::Editor, UserRole::Support, UserRole::Viewer]);

it('can be widened to further roles by configuration', function () {
    config(['security.mfa_required_roles' => ['owner', 'admin', 'support']]);
    $this->actingAs(mfaUser(UserRole::Support));

    $this->get('/admin')->assertRedirect(Filament::getSetUpRequiredMultiFactorAuthenticationUrl());
});

it('keeps the setup screen reachable so the user can finish the setup', function () {
    $this->actingAs(mfaUser(UserRole::Admin));

    $this->get(Filament::getSetUpRequiredMultiFactorAuthenticationUrl())->assertSuccessful();
});

it('makes a promoted user subject to MFA immediately', function () {
    $editor = mfaUser(UserRole::Editor);

    $this->actingAs($editor);
    $this->get('/admin')->assertSuccessful();

    $this->actingAs(mfaUser(UserRole::Owner, withMfa: true));
    app(UserAdministration::class)->changeRole($editor, UserRole::Admin);

    $this->actingAs($editor->refresh());
    $this->get('/admin')->assertRedirect(Filament::getSetUpRequiredMultiFactorAuthenticationUrl());
});

it('resets MFA with sessions ended, a security log entry and a notice to the user', function () {
    Notification::fake();
    $actor = mfaUser(UserRole::Admin, withMfa: true);
    $target = mfaUser(UserRole::Editor, withMfa: true);
    $target->forceFill(['app_authentication_recovery_codes' => ['abc', 'def']])->save();
    DB::table('sessions')->insert(['id' => 'hedef', 'user_id' => $target->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'test', 'payload' => '', 'last_activity' => time()]);

    $this->actingAs($actor);
    app(UserAdministration::class)->resetMfa($target, $actor);

    $target->refresh();

    expect($target->hasMfaEnabled())->toBeFalse()
        ->and($target->app_authentication_recovery_codes)->toBeNull()
        ->and(DB::table('sessions')->where('user_id', $target->id)->count())->toBe(0)
        ->and(Activity::query()->where('log_name', 'security')->where('description', 'mfa_reset')->count())->toBe(1);

    Notification::assertSentTo($target, MfaResetNotice::class);
});

it('lets an owner reset the MFA of another owner but never their own', function () {
    $actor = mfaUser(UserRole::Owner, withMfa: true);
    $this->actingAs($actor);
    $service = app(UserAdministration::class);

    $other = mfaUser(UserRole::Owner, withMfa: true);
    $service->resetMfa($other, $actor);
    expect($other->refresh()->hasMfaEnabled())->toBeFalse();

    // Sahip kendi MFA'sını panelden sıfırlayamaz (kendi hesabı kuralı).
    expect(fn () => $service->resetMfa($actor, $actor))->toThrow(AuthorizationException::class, __('users.protection.self_change'));
});

it('keeps the MFA of the only owner out of an administrator\'s reach', function () {
    $admin = mfaUser(UserRole::Admin, withMfa: true);
    $owner = mfaUser(UserRole::Owner, withMfa: true);
    $this->actingAs($admin);

    // Tek etkin Sahip'in MFA'sı yalnız sunucu erişimli `user:mfa-reset` komutuyla sıfırlanır; panelde rütbe kuralı engeller.
    expect(fn () => app(UserAdministration::class)->resetMfa($owner, $admin))->toThrow(AuthorizationException::class, __('users.protection.rank'))
        ->and($owner->refresh()->hasMfaEnabled())->toBeTrue();
});
