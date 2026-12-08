<?php

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Activitylog\Models\Activity;

describe('users:migrate-roles', function () {
    it('makes the first active account the owner, other active accounts administrators and inactive ones viewers', function () {
        $first = User::factory()->create();
        $second = User::factory()->create();
        $inactive = User::factory()->inactive()->create();

        $this->artisan('users:migrate-roles')->assertSuccessful();

        expect($first->refresh()->role)->toBe(UserRole::Owner)
            ->and($second->refresh()->role)->toBe(UserRole::Admin)
            ->and($inactive->refresh()->role)->toBe(UserRole::Viewer)
            ->and($inactive->is_active)->toBeFalse()
            ->and(Activity::query()->where('log_name', 'security')->where('description', 'role_migrated')->count())->toBe(3);
    });

    it('skips a deactivated account when choosing the owner', function () {
        $inactive = User::factory()->inactive()->create();
        $active = User::factory()->create();

        $this->artisan('users:migrate-roles')->assertSuccessful();

        expect($active->refresh()->role)->toBe(UserRole::Owner)->and($inactive->refresh()->role)->toBe(UserRole::Viewer);
    });

    it('is idempotent once an owner exists', function () {
        $owner = User::factory()->owner()->create();
        $other = User::factory()->create();

        $this->artisan('users:migrate-roles')->assertSuccessful();

        expect($owner->refresh()->role)->toBe(UserRole::Owner)->and($other->refresh()->role)->toBe(UserRole::Viewer)
            ->and(Activity::query()->where('log_name', 'security')->count())->toBe(0);
    });

    it('fails without an active account to promote', function () {
        User::factory()->inactive()->create();

        $this->artisan('users:migrate-roles')->assertFailed();
    });
});

describe('admin seeder', function () {
    beforeEach(fn () => config(['provisioning.admin.email' => 'owner@example.com', 'provisioning.admin.password' => 'Sup3r-Secret-Pass']));

    it('creates the provisioned account as the owner', function () {
        $this->seed(AdminUserSeeder::class);

        $user = User::where('email', 'owner@example.com')->sole();

        expect($user->role)->toBe(UserRole::Owner)->and($user->is_active)->toBeTrue();
    });

    it('restores the owner role when no active owner is left, without touching the password', function () {
        $user = User::factory()->create(['email' => 'owner@example.com', 'password' => 'Original-Pass-1']);

        $this->seed(AdminUserSeeder::class);

        expect($user->refresh()->role)->toBe(UserRole::Owner)
            ->and(Hash::check('Original-Pass-1', $user->password))->toBeTrue();
    });

    it('leaves an existing account alone while an active owner exists', function () {
        User::factory()->owner()->create();
        $user = User::factory()->create(['email' => 'owner@example.com']);

        $this->seed(AdminUserSeeder::class);

        expect($user->refresh()->role)->toBe(UserRole::Viewer);
    });
});
