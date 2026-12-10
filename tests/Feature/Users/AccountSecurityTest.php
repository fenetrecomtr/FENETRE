<?php

use App\Enums\UserRole;
use App\Filament\Pages\Auth\EditProfile;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Filament\Resources\Users\UserResource;
use App\Http\Middleware\EnforceIdleTimeout;
use App\Models\User;
use App\Notifications\Users\EmailChanged;
use App\Notifications\Users\UserInvitation;
use App\Services\Users\UserAdministration;
use App\Support\Security\ActiveSessions;
use Filament\Auth\Events\EmailChangeVerified;
use Filament\Auth\Notifications\VerifyEmailChange;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

beforeEach(fn () => Filament::setCurrentPanel('admin'));

/** Kullanıcı için `sessions` tablosuna açık oturum satırı ekler. */
function openSession(User $user, string $id, string $agent = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15) Chrome/120 Safari/537'): void
{
    DB::table('sessions')->insert(['id' => $id, 'user_id' => $user->id, 'ip_address' => '10.0.0.5', 'user_agent' => $agent, 'payload' => '', 'last_activity' => time()]);
}

describe('profile', function () {
    it('refuses a password change without the current password', function () {
        $user = User::factory()->editor()->create();
        $this->actingAs($user);

        Livewire::test(EditProfile::class)
            ->fillForm(['password' => 'Yeni-Guclu-Parola-2026', 'passwordConfirmation' => 'Yeni-Guclu-Parola-2026'])
            ->call('save')
            ->assertHasFormErrors(['currentPassword']);

        expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
    });

    it('refuses a password change with a wrong current password', function () {
        $user = User::factory()->editor()->create();
        $this->actingAs($user);

        Livewire::test(EditProfile::class)
            ->fillForm(['password' => 'Yeni-Guclu-Parola-2026', 'passwordConfirmation' => 'Yeni-Guclu-Parola-2026', 'currentPassword' => 'yanlis'])
            ->call('save')
            ->assertHasFormErrors(['currentPassword']);

        expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
    });

    it('changes the password with the right current password, ends other sessions and writes the log', function () {
        $user = User::factory()->editor()->create();
        $this->actingAs($user);
        openSession($user, 'baska-oturum');

        Livewire::test(EditProfile::class)
            ->fillForm(['password' => 'Yeni-Guclu-Parola-2026', 'passwordConfirmation' => 'Yeni-Guclu-Parola-2026', 'currentPassword' => 'password'])
            ->call('save')
            ->assertHasNoFormErrors();

        expect(Hash::check('Yeni-Guclu-Parola-2026', $user->refresh()->password))->toBeTrue()
            ->and(DB::table('sessions')->where('id', 'baska-oturum')->exists())->toBeFalse()
            ->and(Activity::query()->where('log_name', 'security')->where('description', 'password_changed')->exists())->toBeTrue();
    });

    it('refuses an email change without the current password', function () {
        $user = User::factory()->editor()->create();
        $this->actingAs($user);

        Livewire::test(EditProfile::class)
            ->fillForm(['email' => 'saldirgan@example.com'])
            ->call('save')
            ->assertHasFormErrors(['currentPassword']);

        expect($user->refresh()->email)->not->toBe('saldirgan@example.com');
    });

    it('keeps the old email until the new address is verified', function () {
        Notification::fake();
        $user = User::factory()->editor()->create(['email' => 'eski@example.com']);
        $this->actingAs($user);

        Livewire::test(EditProfile::class)
            ->fillForm(['email' => 'yeni@example.com', 'currentPassword' => 'password'])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($user->refresh()->email)->toBe('eski@example.com');

        Notification::assertSentOnDemand(VerifyEmailChange::class, fn ($notification, $channels, $notifiable): bool => $notifiable->routes['mail'] === 'yeni@example.com');
    });

    it('notifies the previous address and drops pending link tokens once the new email is verified', function () {
        Notification::fake();
        $user = User::factory()->editor()->create(['email' => 'eski@example.com']);
        $this->actingAs($user);
        DB::table('password_reset_tokens')->insert(['email' => 'eski@example.com', 'token' => 'x', 'created_at' => now()]);
        openSession($user, 'baska-oturum');

        $user->update(['email' => 'yeni@example.com']);
        event(new EmailChangeVerified($user, 'eski@example.com'));

        expect(DB::table('password_reset_tokens')->where('email', 'eski@example.com')->exists())->toBeFalse()
            ->and(DB::table('sessions')->where('id', 'baska-oturum')->exists())->toBeFalse()
            ->and(Activity::query()->where('log_name', 'security')->where('description', 'email_changed')->exists())->toBeTrue();

        Notification::assertSentOnDemand(EmailChanged::class, fn ($notification, $channels, $notifiable): bool => $notifiable->routes['mail'] === 'eski@example.com');
    });
});

describe('sessions', function () {
    it('lists the open sessions of the user and marks the current one', function () {
        $user = User::factory()->editor()->create();
        openSession($user, 'bu-oturum');
        openSession($user, 'diger-oturum', 'Mozilla/5.0 (Windows NT 10.0) Firefox/121');

        $sessions = ActiveSessions::for($user, 'bu-oturum');

        expect($sessions)->toHaveCount(2)
            ->and($sessions->firstWhere('current', true)['device'])->toBe('Chrome / macOS')
            ->and($sessions->firstWhere('current', false)['device'])->toBe('Firefox / Windows');
    });

    it('ends only the other sessions', function () {
        $user = User::factory()->editor()->create();
        $other = User::factory()->editor()->create();
        openSession($user, 'bu-oturum');
        openSession($user, 'diger-oturum');
        openSession($other, 'baskasinin');

        expect(ActiveSessions::revokeOthers($user, 'bu-oturum'))->toBe(1)
            ->and(DB::table('sessions')->pluck('id')->sort()->values()->all())->toBe(['baskasinin', 'bu-oturum']);
    });

    it('shows the sessions section on the profile page', function () {
        $user = User::factory()->editor()->create();
        $this->actingAs($user);

        Livewire::test(EditProfile::class)->assertSee(__('profile.sessions.title'))->assertSee(__('profile.sessions.revoke_others'));
    });
});

describe('invitation guard', function () {
    it('asks for the password before opening an account and creates nothing without it', function () {
        Notification::fake();
        $this->actingAs(User::factory()->owner()->create());

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Kişi', 'email' => 'kisi@example.com', 'locale' => 'tr', 'role' => 'admin'])
            ->call('create')
            ->assertHasFormErrors(['sudo_password' => 'required']);

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Kişi', 'email' => 'kisi@example.com', 'locale' => 'tr', 'role' => 'admin', 'sudo_password' => 'yanlis'])
            ->call('create');

        expect(User::query()->where('email', 'kisi@example.com')->exists())->toBeFalse();
        Notification::assertNothingSent();
    });

    it('opens the account once the password is confirmed', function () {
        Notification::fake();
        $this->actingAs(User::factory()->owner()->create());

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Kişi', 'email' => 'kisi@example.com', 'locale' => 'tr', 'role' => 'admin', 'sudo_password' => 'password'])
            ->call('create')
            ->assertHasNoFormErrors();

        expect(User::query()->where('email', 'kisi@example.com')->value('role'))->toBe(UserRole::Admin);
        Notification::assertSentTo(User::query()->where('email', 'kisi@example.com')->first(), UserInvitation::class);
    });

    it('keeps users without the role assignment permission out of the invitation form', function () {
        $this->actingAs(User::factory()->editor()->create());

        Livewire::test(CreateUser::class)->assertForbidden();
    });
});

describe('email change', function () {
    it('keeps the email read-only on the edit form', function () {
        $this->actingAs(User::factory()->admin()->create());
        $target = User::factory()->editor()->create(['email' => 'hedef@example.com']);

        Livewire::test(EditUser::class, ['record' => $target->getRouteKey()])
            ->fillForm(['name' => 'Yeni Ad', 'email' => 'saldirgan@example.com'])
            ->call('save');

        expect($target->refresh()->email)->toBe('hedef@example.com')->and($target->name)->toBe('Yeni Ad');
    });

    it('needs the password for the dedicated action', function () {
        $this->actingAs(User::factory()->admin()->create());
        $target = User::factory()->editor()->create(['email' => 'hedef@example.com']);

        Livewire::test(ViewUser::class, ['record' => $target->getRouteKey()])
            ->callAction('changeEmail', ['email' => 'yeni@example.com', 'sudo_password' => 'yanlis']);

        expect($target->refresh()->email)->toBe('hedef@example.com');

        Livewire::test(ViewUser::class, ['record' => $target->getRouteKey()])
            ->callAction('changeEmail', ['email' => 'yeni@example.com', 'sudo_password' => 'password']);

        expect($target->refresh()->email)->toBe('yeni@example.com');
    });

    it('ends the target sessions, notifies the old address and clears link tokens', function () {
        Notification::fake();
        $admin = User::factory()->admin()->create();
        $target = User::factory()->editor()->create(['email' => 'hedef@example.com']);
        openSession($target, 'hedef-oturum');
        DB::table('invitation_tokens')->insert(['email' => 'hedef@example.com', 'token' => 'x', 'created_at' => now()]);

        app(UserAdministration::class)->changeEmail($target, 'Yeni@Example.com', $admin);

        expect($target->refresh()->email)->toBe('yeni@example.com')
            ->and(DB::table('sessions')->where('user_id', $target->id)->exists())->toBeFalse()
            ->and(DB::table('invitation_tokens')->where('email', 'hedef@example.com')->exists())->toBeFalse()
            ->and(Activity::query()->where('log_name', 'security')->where('description', 'email_changed')->exists())->toBeTrue();

        Notification::assertSentOnDemand(EmailChanged::class);
    });

    it('re-sends a pending invitation to the new address', function () {
        Notification::fake();
        $owner = User::factory()->owner()->create();
        $service = app(UserAdministration::class);
        $invited = $service->invite(['name' => 'Davetli', 'email' => 'davetli@example.com', 'locale' => 'tr', 'role' => 'editor'], $owner);

        $service->changeEmail($invited, 'yeni@example.com', $owner);

        Notification::assertSentToTimes($invited->refresh(), UserInvitation::class, 2);
    });

    it('refuses to change the email of a higher rank', function () {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->owner()->create();

        expect(fn () => app(UserAdministration::class)->changeEmail($owner, 'x@example.com', $admin))
            ->toThrow(AuthorizationException::class);
    });
});

describe('deleted users', function () {
    it('cannot be edited, restoring needs the password', function () {
        $this->actingAs(User::factory()->owner()->create());
        $target = User::factory()->editor()->create();
        $target->delete();

        expect(UserResource::canEdit($target))->toBeFalse();

        $page = Livewire::test(ViewUser::class, ['record' => $target->getRouteKey()]);

        $page->callAction('restoreUser', ['sudo_password' => 'yanlis']);
        expect($target->refresh()->trashed())->toBeTrue();

        // Doğru parola ile aynı eylem kaydı geri yükler; yani eylem çalışır, yalnız parola engeli tutar.
        $page->callAction('restoreUser', ['sudo_password' => 'password']);
        expect($target->refresh()->trashed())->toBeFalse();
    });
});

describe('idle timeout', function () {
    // Test ortamında zorunlu MFA rolleri boştur; boşta kalma süresi aynı ayrıcalıklı rol listesini kullanır.
    beforeEach(fn () => config(['security.mfa_required_roles' => ['owner', 'admin']]));

    /** Verilen kullanıcı ve oturum değeriyle ara katmanı çalıştırır; `null` dönerse istek geçmiştir. */
    function runIdle(User $user, ?int $lastActivity, ?array $livewire = null): array
    {
        test()->actingAs($user);

        $request = Request::create('/admin', $livewire === null ? 'GET' : 'POST', [], [], [], [], $livewire === null ? null : json_encode($livewire));

        if ($livewire !== null) {
            $request->headers->set('X-Livewire', '1');
            $request->headers->set('Content-Type', 'application/json');
        }

        $request->setLaravelSession(app('session.store'));
        $lastActivity !== null && $request->session()->put('idle_last_activity', $lastActivity);

        $response = app(EnforceIdleTimeout::class)->handle($request, fn () => response('ok'));

        return [$response, $request->session()->get('idle_last_activity')];
    }

    it('signs out a privileged user who was idle too long', function () {
        $owner = User::factory()->owner()->create();

        [$response] = runIdle($owner, now()->subMinutes(31)->timestamp);

        expect($response->isRedirect())->toBeTrue()->and(auth()->check())->toBeFalse();
    });

    it('keeps a privileged user inside the window and refreshes the activity time', function () {
        $admin = User::factory()->admin()->create();
        $old = now()->subMinutes(10)->timestamp;

        [$response, $stored] = runIdle($admin, $old);

        expect($response->getContent())->toBe('ok')->and($stored)->toBeGreaterThan($old);
    });

    it('does not apply to lower roles', function () {
        [$response] = runIdle(User::factory()->editor()->create(), now()->subHours(5)->timestamp);

        expect($response->getContent())->toBe('ok');
    });

    it('does not count a background poll as activity', function () {
        $admin = User::factory()->admin()->create();
        $old = now()->subMinutes(10)->timestamp;
        $poll = ['components' => [['snapshot' => '{}', 'updates' => [], 'calls' => [['method' => '$refresh', 'params' => []]]]]];

        [$response, $stored] = runIdle($admin, $old, $poll);

        expect($response->getContent())->toBe('ok')->and($stored)->toBe($old);
    });

    it('counts a real Livewire interaction as activity', function () {
        $admin = User::factory()->admin()->create();
        $old = now()->subMinutes(10)->timestamp;
        $action = ['components' => [['snapshot' => '{}', 'updates' => [], 'calls' => [['method' => 'save', 'params' => []]]]]];

        [, $stored] = runIdle($admin, $old, $action);

        expect($stored)->toBeGreaterThan($old);
    });

    it('can be disabled', function () {
        config(['security.idle_timeout_minutes' => 0]);

        [$response] = runIdle(User::factory()->owner()->create(), now()->subDays(2)->timestamp);

        expect($response->getContent())->toBe('ok');
    });
});

describe('api user endpoint', function () {
    it('does not exist: token identity is served only by the audited v1 API', function () {
        Sanctum::actingAs(User::factory()->editor()->create());

        $this->getJson('/api/user')->assertNotFound();
    });
});

describe('trusted proxies', function () {
    beforeEach(fn () => Route::get('/_client-ip', fn () => request()->ip()));

    it('ignores forwarded headers when no proxy is trusted', function () {
        config(['security.trusted_proxies' => null]);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])->withHeader('X-Forwarded-For', '9.9.9.9')
            ->get('/_client-ip')->assertContent('10.0.0.1');
    });

    it('reads the client address behind a configured proxy', function () {
        config(['security.trusted_proxies' => '10.0.0.1']);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])->withHeader('X-Forwarded-For', '9.9.9.9')
            ->get('/_client-ip')->assertContent('9.9.9.9');
    });

    it('does not trust forwarded headers from an unlisted address', function () {
        config(['security.trusted_proxies' => '10.0.0.1']);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])->withHeader('X-Forwarded-For', '9.9.9.9')
            ->get('/_client-ip')->assertContent('10.0.0.2');
    });
});
