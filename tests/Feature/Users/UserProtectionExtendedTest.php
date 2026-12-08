<?php

use App\Enums\UserRole;
use App\Models\User;
use App\Services\Users\UserAdministration;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\File;

it('does not let an administrator create an owner or another administrator through the service', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    foreach (['owner', 'admin'] as $role) {
        expect(fn () => app(UserAdministration::class)->invite(['name' => 'X', 'email' => "{$role}@example.com", 'locale' => 'tr', 'role' => $role], $admin))
            ->toThrow(AuthorizationException::class);
    }

    expect(User::query()->whereIn('email', ['owner@example.com', 'admin@example.com'])->count())->toBe(0);
});

it('does not let a non-privileged role create accounts at all', function () {
    $editor = User::factory()->editor()->create();
    $this->actingAs($editor);

    expect(fn () => app(UserAdministration::class)->invite(['name' => 'X', 'email' => 'x@example.com', 'locale' => 'tr', 'role' => 'viewer'], $editor))
        ->toThrow(AuthorizationException::class);
});

it('keeps role and active state out of mass assignment', function () {
    $user = User::create(['name' => 'X', 'email' => 'x@example.com', 'password' => 'Cok-Guclu-Parola-26', 'locale' => 'tr', 'role' => 'owner', 'is_active' => false, 'locked_until' => now()->addDay()]);

    $user->refresh();

    expect($user->role)->toBe(UserRole::Viewer)->and($user->is_active)->toBeTrue()->and($user->locked_until)->toBeNull();
});

it('lets an administrator not deactivate or demote a peer administrator or the owner', function () {
    $admin = User::factory()->admin()->create();
    $peer = User::factory()->admin()->create();
    $owner = User::factory()->owner()->create();
    $this->actingAs($admin);

    expect(fn () => $peer->forceFill(['is_active' => false])->save())->toThrow(AuthorizationException::class)
        ->and(fn () => $owner->forceFill(['role' => UserRole::Viewer])->save())->toThrow(AuthorizationException::class)
        ->and(fn () => $owner->delete())->toThrow(AuthorizationException::class);
});

it('keeps the remaining owner protected after one of two owners is removed', function () {
    $actor = User::factory()->owner()->create();
    $second = User::factory()->owner()->create();
    $this->actingAs($actor);

    app(UserAdministration::class)->delete($second);

    expect(fn () => app(UserAdministration::class)->setActive($actor, false))->toThrow(AuthorizationException::class);
});

it('never compares literal role names in application code', function () {
    $hits = collect(File::allFiles(app_path()))
        ->filter(fn ($file): bool => preg_match('/role\s*===?\s*[\'"](owner|admin)[\'"]/', $file->getContents()) === 1)
        ->count();

    expect($hits)->toBe(0);
});
