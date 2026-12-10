<?php

use App\Filament\Pages\Auth\ResetPassword;
use App\Models\User;
use App\Notifications\Users\PasswordResetByAdmin;
use App\Notifications\Users\UserInvitation;
use App\Services\Users\UserAdministration;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

beforeEach(fn () => Filament::setCurrentPanel('admin'));

/** Davet/sıfırlama e-postasındaki bağlantıdan belirteci çıkarır. */
function tokenFrom(User $user, string $notification): string
{
    $url = null;

    Notification::assertSentTo($user, $notification, function ($sent) use ($user, &$url): bool {
        $url = $sent->toMail($user)->actionUrl;

        return true;
    });

    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

    return $query['token'];
}

function setPasswordWith(string $email, string $token, string $password): void
{
    Livewire::withQueryParams(['email' => $email, 'token' => $token])
        ->test(ResetPassword::class)
        ->fillForm(['password' => $password, 'passwordConfirmation' => $password])
        ->call('resetPassword');
}

function invitedUser(): User
{
    return app(UserAdministration::class)->invite(
        ['name' => 'Davetli', 'email' => 'davetli@example.com', 'locale' => 'tr', 'role' => 'editor'],
        User::factory()->owner()->create(),
    );
}

it('lets the invited user set a password through the signed link exactly once', function () {
    Notification::fake();
    $user = invitedUser();
    $token = tokenFrom($user, UserInvitation::class);

    setPasswordWith($user->email, $token, 'Guclu-Bir-Parola-2026');

    $user->refresh();

    expect(Hash::check('Guclu-Bir-Parola-2026', $user->password))->toBeTrue()
        ->and($user->isInvitationPending())->toBeFalse()
        ->and($user->invited_at)->not->toBeNull();

    // Aynı bağlantı ikinci kez kullanılamaz.
    setPasswordWith($user->email, $token, 'Baska-Bir-Parola-2026');

    expect(Hash::check('Baska-Bir-Parola-2026', $user->refresh()->password))->toBeFalse();

    expect(Activity::query()->where('log_name', 'auth')->where('description', 'invitation_accepted')->exists())->toBeTrue();
});

it('rejects the link after 72 hours', function () {
    Notification::fake();
    $user = invitedUser();
    $token = tokenFrom($user, UserInvitation::class);

    $this->travel(73)->hours();

    setPasswordWith($user->email, $token, 'Guclu-Bir-Parola-2026');

    expect($user->refresh()->isInvitationPending())->toBeTrue();
});

it('accepts the link inside its lifetime', function () {
    Notification::fake();
    $user = invitedUser();
    $token = tokenFrom($user, UserInvitation::class);

    $this->travel(71)->hours();

    setPasswordWith($user->email, $token, 'Guclu-Bir-Parola-2026');

    expect($user->refresh()->isInvitationPending())->toBeFalse();
});

it('invalidates the previous link when the invitation is renewed', function () {
    Notification::fake();
    $user = invitedUser();
    $first = tokenFrom($user, UserInvitation::class);

    Notification::fake();
    app(UserAdministration::class)->resendInvitation($user, User::factory()->owner()->create());
    $second = tokenFrom($user, UserInvitation::class);

    setPasswordWith($user->email, $first, 'Guclu-Bir-Parola-2026');
    expect($user->refresh()->isInvitationPending())->toBeTrue();

    setPasswordWith($user->email, $second, 'Guclu-Bir-Parola-2026');
    expect($user->refresh()->isInvitationPending())->toBeFalse();
});

it('rejects a weak password', function () {
    Notification::fake();
    $user = invitedUser();
    $token = tokenFrom($user, UserInvitation::class);

    Livewire::withQueryParams(['email' => $user->email, 'token' => $token])
        ->test(ResetPassword::class)
        ->fillForm(['password' => 'kisa', 'passwordConfirmation' => 'kisa'])
        ->call('resetPassword')
        ->assertHasFormErrors(['password']);

    expect($user->refresh()->isInvitationPending())->toBeTrue();
});

it('never puts a password into the mail or the log', function () {
    Notification::fake();
    $user = invitedUser();

    Notification::assertSentTo($user, UserInvitation::class, function ($sent) use ($user): bool {
        $mail = $sent->toMail($user);
        $text = implode(' ', array_merge($mail->introLines, $mail->outroLines, [$mail->subject, $mail->actionUrl]));

        return ! str_contains(strtolower($text), 'password=') && ! str_contains($text, $user->password);
    });

    expect(json_encode(Activity::query()->get()->toArray()))->not->toContain($user->password);

    // Kullanıcı kendi parolasını belirledikten sonra da ne düz parola ne de yeni özet etkinlik günlüğüne düşer.
    setPasswordWith($user->email, tokenFrom($user, UserInvitation::class), 'Guclu-Bir-Parola-2026');
    $user->refresh();

    $log = json_encode(Activity::query()->get()->toArray());

    expect(Hash::check('Guclu-Bir-Parola-2026', $user->password))->toBeTrue()
        ->and($log)->not->toContain('Guclu-Bir-Parola-2026')
        ->and($log)->not->toContain($user->password);
});

it('sends a reset link, ends the sessions and keeps the password hidden from the administrator', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create();
    $editor = User::factory()->editor()->create();
    DB::table('sessions')->insert(['id' => 'hedef', 'user_id' => $editor->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'test', 'payload' => '', 'last_activity' => time()]);

    $this->actingAs($admin);
    app(UserAdministration::class)->sendPasswordReset($editor, $admin);

    Notification::assertSentTo($editor, PasswordResetByAdmin::class);
    expect(DB::table('sessions')->where('user_id', $editor->id)->count())->toBe(0);
});

it('keeps the public password reset link short-lived while the invitation link lasts 72 hours', function () {
    expect(config('auth.passwords.users.expire'))->toBe(60)
        ->and(config('auth.passwords.invitations.expire'))->toBe(4320);
});

it('rejects an administrator-initiated reset link after an hour', function () {
    Notification::fake();
    $editor = User::factory()->editor()->create();
    $admin = User::factory()->admin()->create();

    app(UserAdministration::class)->sendPasswordReset($editor, $admin);
    $token = tokenFrom($editor, PasswordResetByAdmin::class);

    $this->travel(61)->minutes();
    setPasswordWith($editor->email, $token, 'Guclu-Bir-Parola-2026');

    expect(Hash::check('Guclu-Bir-Parola-2026', $editor->refresh()->password))->toBeFalse();
});

it('accepts an administrator-initiated reset link inside the hour', function () {
    Notification::fake();
    $editor = User::factory()->editor()->create();
    $admin = User::factory()->admin()->create();

    app(UserAdministration::class)->sendPasswordReset($editor, $admin);
    $token = tokenFrom($editor, PasswordResetByAdmin::class);

    $this->travel(59)->minutes();
    setPasswordWith($editor->email, $token, 'Guclu-Bir-Parola-2026');

    expect(Hash::check('Guclu-Bir-Parola-2026', $editor->refresh()->password))->toBeTrue();
});

it('does not queue the mails that carry a token', function () {
    expect(is_subclass_of(UserInvitation::class, ShouldQueue::class))->toBeFalse()
        ->and(is_subclass_of(PasswordResetByAdmin::class, ShouldQueue::class))->toBeFalse();
});

it('throttles repeated link mails to the same user', function () {
    Notification::fake();
    $admin = User::factory()->admin()->create();
    $editor = User::factory()->editor()->create();
    $service = app(UserAdministration::class);

    $service->sendPasswordReset($editor, $admin);

    expect(fn () => $service->sendPasswordReset($editor, $admin))->toThrow(AuthorizationException::class);

    Notification::assertSentToTimes($editor, PasswordResetByAdmin::class, 1);
});
