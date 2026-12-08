<?php

use App\Enums\UserRole;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Notifications\Users\UserInvitation;
use App\Support\Security\SudoMode;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(fn () => Filament::setCurrentPanel('admin'));

function signInAs(UserRole $role): User
{
    $user = User::factory()->state(['role' => $role])->create();
    test()->actingAs($user);

    return $user;
}

describe('access', function () {
    it('opens the user list only for roles with the users permission', function (UserRole $role, bool $allowed) {
        signInAs($role);

        $allowed
            ? Livewire::test(ListUsers::class)->assertSuccessful()
            : $this->get(UserResource::getUrl('index'))->assertForbidden();
    })->with([
        'owner' => [UserRole::Owner, true],
        'admin' => [UserRole::Admin, true],
        'editor' => [UserRole::Editor, false],
        'support' => [UserRole::Support, false],
        'viewer' => [UserRole::Viewer, false],
    ]);

    it('never offers users in the global search', function () {
        signInAs(UserRole::Owner);

        expect(UserResource::canGloballySearch())->toBeFalse();
    });

    it('addresses records by a readable name-based key, not by the ULID', function () {
        signInAs(UserRole::Owner);
        $target = User::factory()->editor()->create();

        expect(UserResource::getUrl('view', ['record' => $target]))->toEndWith('-'.$target->id)
            ->and(UserResource::getUrl('view', ['record' => $target]))->not->toContain($target->public_id);

        $this->get(UserResource::getUrl('view', ['record' => $target]))->assertOk();
    });
});

describe('invitation', function () {
    it('creates the account and mails a password link without ever showing a password', function () {
        Notification::fake();
        $admin = signInAs(UserRole::Admin);

        Livewire::test(CreateUser::class)
            ->assertFormFieldExists('name')
            ->assertFormFieldDoesNotExist('password')
            ->fillForm(['name' => 'Yeni Kişi', 'email' => 'Yeni.Kisi@example.com', 'locale' => 'en', 'role' => 'editor', 'sudo_password' => 'password'])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::query()->where('email', 'yeni.kisi@example.com')->firstOrFail();

        expect($user->role)->toBe(UserRole::Editor)
            ->and($user->isInvitationPending())->toBeTrue()
            ->and($user->invited_by)->toBe($admin->id)
            ->and($user->public_id)->toHaveLength(26);

        Notification::assertSentTo($user, UserInvitation::class);
    });

    it('does not offer the owner or admin roles to an administrator', function () {
        signInAs(UserRole::Admin);

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Kişi', 'email' => 'kisi@example.com', 'locale' => 'tr', 'role' => 'admin'])
            ->call('create')
            ->assertHasFormErrors(['role']);

        expect(User::query()->where('email', 'kisi@example.com')->exists())->toBeFalse();
    });

    it('rejects an email that already exists, including a deleted account', function () {
        signInAs(UserRole::Owner);
        $deleted = User::factory()->editor()->create();
        $deleted->delete();

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Kişi', 'email' => $deleted->email, 'locale' => 'tr', 'role' => 'viewer'])
            ->call('create')
            ->assertHasFormErrors(['email']);
    });
});

describe('hierarchy', function () {
    it('lets an administrator manage lower ranks but not owners or other administrators', function () {
        $admin = signInAs(UserRole::Admin);
        $editor = User::factory()->editor()->create();
        $owner = User::factory()->owner()->create();
        $peer = User::factory()->admin()->create();

        expect(UserResource::canEdit($editor))->toBeTrue()
            ->and(UserResource::canEdit($owner))->toBeFalse()
            ->and(UserResource::canEdit($peer))->toBeFalse()
            ->and(UserResource::canEdit($admin))->toBeFalse();

        $this->get(UserResource::getUrl('edit', ['record' => $owner]))->assertForbidden();
        $this->get(UserResource::getUrl('view', ['record' => $owner]))->assertSuccessful();
    });

    it('rejects a hidden action called directly on a record of higher rank', function () {
        signInAs(UserRole::Admin);
        $owner = User::factory()->owner()->create();
        withSudo();

        Livewire::test(ViewUser::class, ['record' => $owner->getRouteKey()])
            ->assertActionHidden('deleteUser')
            ->call('mountAction', 'deleteUser')
            ->call('callMountedAction');

        expect($owner->refresh()->trashed())->toBeFalse();
    });

    it('does not let anyone act on their own account', function () {
        $owner = signInAs(UserRole::Owner);
        User::factory()->owner()->create();

        Livewire::test(ViewUser::class, ['record' => $owner->getRouteKey()])
            ->assertActionHidden('changeRole')
            ->assertActionHidden('toggleActive')
            ->assertActionHidden('deleteUser');
    });

    it('ignores a role injected into the edit form', function () {
        $admin = signInAs(UserRole::Admin);
        $editor = User::factory()->editor()->create();

        Livewire::test(EditUser::class, ['record' => $editor->getRouteKey()])
            ->fillForm(['name' => 'Yeni Ad'])
            ->set('data.role', 'owner')
            ->call('save');

        expect($editor->refresh()->role)->toBe(UserRole::Editor)->and($editor->name)->toBe('Yeni Ad');
        expect($admin->refresh()->role)->toBe(UserRole::Admin);
    });
});

describe('sensitive actions', function () {
    it('asks for the password and rejects a wrong one', function () {
        signInAs(UserRole::Owner);
        $editor = User::factory()->editor()->create();

        Livewire::test(ViewUser::class, ['record' => $editor->getRouteKey()])
            ->callAction('changeRole', ['role' => 'support', 'sudo_password' => 'yanlis-parola']);

        expect($editor->refresh()->role)->toBe(UserRole::Editor);
    });

    it('changes the role with the password, ends the sessions of the target and resets the sudo window', function () {
        $owner = signInAs(UserRole::Owner);
        $editor = User::factory()->editor()->create();
        DB::table('sessions')->insert(['id' => 'hedef-oturum', 'user_id' => $editor->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'test', 'payload' => '', 'last_activity' => time()]);

        Livewire::test(ViewUser::class, ['record' => $editor->getRouteKey()])
            ->callAction('changeRole', ['role' => 'support', 'sudo_password' => 'password']);

        expect($editor->refresh()->role)->toBe(UserRole::Support)
            ->and(DB::table('sessions')->where('user_id', $editor->id)->count())->toBe(0)
            ->and(SudoMode::isActive())->toBeFalse();
    });

    it('deactivates, ends sessions and later reactivates', function () {
        signInAs(UserRole::Owner);
        $editor = User::factory()->editor()->create();
        DB::table('sessions')->insert(['id' => 'hedef-oturum', 'user_id' => $editor->id, 'ip_address' => '127.0.0.1', 'user_agent' => 'test', 'payload' => '', 'last_activity' => time()]);
        $editor->createToken('api');

        Livewire::test(ViewUser::class, ['record' => $editor->getRouteKey()])
            ->callAction('toggleActive', ['sudo_password' => 'password']);

        expect($editor->refresh()->is_active)->toBeFalse()
            ->and(DB::table('sessions')->where('user_id', $editor->id)->count())->toBe(0)
            ->and($editor->tokens()->count())->toBe(0);

        // Pencere hâlâ açıktır: parola yeniden istenmez.
        Livewire::test(ViewUser::class, ['record' => $editor->getRouteKey()])
            ->callAction('toggleActive');

        expect($editor->refresh()->is_active)->toBeTrue();
    });

    it('soft deletes and restores a user while keeping the email reserved', function () {
        signInAs(UserRole::Owner);
        $editor = User::factory()->editor()->create();

        Livewire::test(ViewUser::class, ['record' => $editor->getRouteKey()])
            ->callAction('deleteUser', ['sudo_password' => 'password']);

        expect($editor->refresh()->trashed())->toBeTrue()
            ->and(User::query()->where('email', $editor->email)->exists())->toBeFalse()
            ->and(User::withTrashed()->where('email', $editor->email)->exists())->toBeTrue();

        Livewire::test(ViewUser::class, ['record' => $editor->getRouteKey()])->callAction('restoreUser');

        expect($editor->refresh()->trashed())->toBeFalse();
    });

    it('hides the privileged actions from roles without the permission', function () {
        signInAs(UserRole::Admin);
        $editor = User::factory()->editor()->create();
        $mfaUser = User::factory()->support()->create(['app_authentication_secret' => 'GEZDGNBVGY3TQOJQ']);

        Livewire::test(ViewUser::class, ['record' => $editor->getRouteKey()])
            ->assertActionVisible('changeRole')
            ->assertActionHidden('resetMfa');

        Livewire::test(ViewUser::class, ['record' => $mfaUser->getRouteKey()])->assertActionVisible('resetMfa');
    });
});
