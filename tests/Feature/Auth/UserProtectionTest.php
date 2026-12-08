<?php

use App\Enums\UserRole;
use App\Models\User;
use App\Services\Users\UserAdministration;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;

function makeUser(UserRole $role, array $attributes = []): User
{
    return User::factory()->state(array_merge(['role' => $role], $attributes))->create();
}

describe('gate', function () {
    it('lets only an active owner through the before hook and never returns a denial', function () {
        $owner = makeUser(UserRole::Owner);
        $inactiveOwner = makeUser(UserRole::Owner, ['is_active' => false]);
        $viewer = makeUser(UserRole::Viewer);

        expect(Gate::forUser($owner)->allows('settings_pwa.manage_critical'))->toBeTrue()
            ->and(Gate::forUser($inactiveOwner)->allows('settings_pwa.manage_critical'))->toBeFalse()
            // Sahip dışındaki roller reddedilmez, kendi izinleriyle değerlendirilir (before ne true ne false verir).
            ->and(Gate::forUser($viewer)->allows('customers.view'))->toBeTrue()
            ->and(Gate::forUser($viewer)->allows('customers.delete'))->toBeFalse();
    });

    it('keeps guests out of every permission', function () {
        expect(Gate::allows('dashboard.view'))->toBeFalse();
    });
});

describe('last owner', function () {
    it('cannot be deleted, deactivated or demoted', function () {
        $owner = makeUser(UserRole::Owner);

        expect(fn () => $owner->delete())->toThrow(AuthorizationException::class)
            ->and(fn () => $owner->forceFill(['is_active' => false])->save())->toThrow(AuthorizationException::class)
            ->and(fn () => $owner->forceFill(['role' => UserRole::Admin])->save())->toThrow(AuthorizationException::class);

        expect($owner->refresh()->role)->toBe(UserRole::Owner)->and($owner->is_active)->toBeTrue();
    });

    it('is protected through the service as well', function () {
        $owner = makeUser(UserRole::Owner);

        $service = app(UserAdministration::class);

        expect(fn () => $service->changeRole($owner, UserRole::Viewer))->toThrow(AuthorizationException::class)
            ->and(fn () => $service->setActive($owner, false))->toThrow(AuthorizationException::class)
            ->and(fn () => $service->delete($owner))->toThrow(AuthorizationException::class);
    });

    it('allows demoting one of two owners and then protects the remaining one', function () {
        $first = makeUser(UserRole::Owner);
        $second = makeUser(UserRole::Owner);

        app(UserAdministration::class)->changeRole($first, UserRole::Admin);

        expect($first->refresh()->role)->toBe(UserRole::Admin)
            ->and(fn () => $second->delete())->toThrow(AuthorizationException::class);
    });

    it('does not count a deactivated owner as a remaining owner', function () {
        $active = makeUser(UserRole::Owner);
        makeUser(UserRole::Owner, ['is_active' => false]);

        expect(fn () => $active->delete())->toThrow(AuthorizationException::class);
    });
});

describe('self change and rank limits', function () {
    it('forbids changing your own role, status or account', function () {
        $owner = makeUser(UserRole::Owner);
        makeUser(UserRole::Owner);
        $this->actingAs($owner);

        expect(fn () => $owner->forceFill(['role' => UserRole::Admin])->save())->toThrow(AuthorizationException::class)
            ->and(fn () => $owner->forceFill(['is_active' => false])->save())->toThrow(AuthorizationException::class)
            ->and(fn () => $owner->delete())->toThrow(AuthorizationException::class);
    });

    it('lets an administrator manage lower ranks only and never assign owner or administrator', function () {
        $admin = makeUser(UserRole::Admin);
        $otherAdmin = makeUser(UserRole::Admin);
        $owner = makeUser(UserRole::Owner);
        $editor = makeUser(UserRole::Editor);
        $this->actingAs($admin);

        $service = app(UserAdministration::class);

        $service->changeRole($editor, UserRole::Support);
        $service->setActive($editor, false);

        expect($editor->refresh()->role)->toBe(UserRole::Support)->and($editor->is_active)->toBeFalse()
            ->and(fn () => $service->changeRole($editor, UserRole::Admin))->toThrow(AuthorizationException::class)
            ->and(fn () => $service->changeRole($editor, UserRole::Owner))->toThrow(AuthorizationException::class)
            ->and(fn () => $service->changeRole($otherAdmin, UserRole::Viewer))->toThrow(AuthorizationException::class)
            ->and(fn () => $service->setActive($otherAdmin, false))->toThrow(AuthorizationException::class)
            ->and(fn () => $service->changeRole($owner, UserRole::Viewer))->toThrow(AuthorizationException::class)
            ->and(fn () => $service->delete($owner))->toThrow(AuthorizationException::class);
    });

    it('lets an owner appoint a new owner and administrator', function () {
        $owner = makeUser(UserRole::Owner);
        $editor = makeUser(UserRole::Editor);
        $this->actingAs($owner);

        app(UserAdministration::class)->changeRole($editor, UserRole::Owner);

        expect($editor->refresh()->role)->toBe(UserRole::Owner);
    });

    it('forbids accounts below administrator from managing anyone', function (UserRole $role) {
        $actor = makeUser($role);
        $viewer = makeUser(UserRole::Viewer);
        $this->actingAs($actor);

        expect(fn () => app(UserAdministration::class)->changeRole($viewer, UserRole::Editor))->toThrow(AuthorizationException::class)
            ->and(fn () => app(UserAdministration::class)->delete($viewer))->toThrow(AuthorizationException::class);
    })->with([[UserRole::Editor], [UserRole::Support], [UserRole::Viewer]]);

    it('forbids an inactive administrator from managing anyone', function () {
        $actor = makeUser(UserRole::Admin, ['is_active' => false]);
        $viewer = makeUser(UserRole::Viewer);
        $this->actingAs($actor);

        expect(fn () => app(UserAdministration::class)->changeRole($viewer, UserRole::Editor))->toThrow(AuthorizationException::class);
    });

    it('lists the roles each actor may assign', function () {
        $service = app(UserAdministration::class);

        expect($service->assignableRoles(makeUser(UserRole::Owner)))->toBe(UserRole::cases())
            ->and($service->assignableRoles(makeUser(UserRole::Admin)))->toBe([UserRole::Editor, UserRole::Support, UserRole::Viewer])
            ->and($service->assignableRoles(makeUser(UserRole::Editor)))->toBe([])
            ->and($service->assignableRoles(null))->toBe([]);
    });
});

describe('mass assignment', function () {
    it('ignores role and active flag in fill and create', function () {
        $user = User::create([
            'name' => 'Test',
            'email' => 'test@example.com',
            'password' => 'Sup3r-Secret-Pass',
            'role' => 'owner',
            'is_active' => false,
        ]);

        expect($user->refresh()->role)->toBe(UserRole::Viewer)->and($user->is_active)->toBeTrue();

        $user->fill(['role' => 'owner', 'is_active' => false])->save();

        expect($user->refresh()->role)->toBe(UserRole::Viewer)->and($user->is_active)->toBeTrue();
    });
});

describe('console commands without a session', function () {
    it('may assign roles but still never remove the last owner', function () {
        $owner = makeUser(UserRole::Owner);
        $viewer = makeUser(UserRole::Viewer);

        $viewer->forceFill(['role' => UserRole::Owner])->save();
        $viewer->forceFill(['role' => UserRole::Viewer])->save();

        expect($viewer->refresh()->role)->toBe(UserRole::Viewer)
            ->and(fn () => $owner->forceFill(['role' => UserRole::Viewer])->save())->toThrow(AuthorizationException::class);
    });
});

it('labels every role in each supported language', function () {
    foreach (array_keys(config('locales.supported')) as $locale) {
        app()->setLocale($locale);

        foreach (UserRole::cases() as $role) {
            expect($role->label())->not->toStartWith('permissions.')
                ->and($role->description())->not->toStartWith('permissions.');
        }
    }
});
