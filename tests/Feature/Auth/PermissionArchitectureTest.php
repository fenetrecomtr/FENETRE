<?php

use App\Auth\Concerns\AuthorizesByPermission;
use App\Auth\Concerns\AuthorizesWidgetByPermission;
use App\Auth\Permission;
use App\Auth\RolePermissions;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Installation;
use App\Models\ModulePrice;
use App\Models\PlanPrice;
use Filament\Facades\Filament;
use Filament\Resources\RelationManagers\RelationManager;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;

/*
 * Keşif testleri: panele yeni bir kaynak, sayfa veya bileşen eklendiğinde izin kapısı unutulursa burada kırılır.
 */

beforeEach(fn () => Filament::setCurrentPanel('admin'));

it('has a policy for every resource model and every relation manager model', function () {
    $missing = [];
    $checked = collect();

    foreach (Filament::getCurrentPanel()->getResources() as $resource) {
        $models = [$resource::getModel()];

        foreach ($resource::getRelations() as $relation) {
            $relation = is_string($relation) ? $relation : $relation->getManager();

            if (is_subclass_of($relation, RelationManager::class)) {
                $models[] = (new ($resource::getModel()))->{$relation::getRelationshipName()}()->getRelated()::class;
            }
        }

        foreach ($models as $model) {
            $checked->push($model);

            if (Gate::getPolicyFor($model) === null) {
                $missing[] = "{$resource} -> {$model}";
            }
        }
    }

    expect($missing)->toBe([])
        ->and($checked->unique()->all())->toContain(Customer::class, CustomerContact::class, Installation::class, PlanPrice::class, ModulePrice::class);
});

it('gates every panel page behind a permission', function () {
    $ungated = collect(Filament::getCurrentPanel()->getPages())
        ->reject(fn (string $page): bool => in_array(AuthorizesByPermission::class, class_uses_recursive($page), true))
        ->values()
        ->all();

    expect($ungated)->toBe([]);
});

it('gates every dashboard widget behind a permission', function () {
    $ungated = collect(Filament::getCurrentPanel()->getWidgets())
        ->reject(fn (string $widget): bool => in_array(AuthorizesWidgetByPermission::class, class_uses_recursive($widget), true))
        ->values()
        ->all();

    expect($ungated)->toBe([]);
});

it('keeps permission values well formed and unique', function () {
    $values = array_map(fn (Permission $permission): string => $permission->value, Permission::cases());

    expect($values)->each->toMatch('/^[a-z_]+\.[a-z_]+$/')
        ->and(array_unique($values))->toHaveCount(count($values));
});

it('never defines a dead permission: each one is enforced by a policy, page, widget or action', function () {
    expect(Artisan::call('permissions:check'))->toBe(0)
        ->and(Artisan::output())->not->toContain('Ölü izin');
});

it('grants the owner every permission and treats the critical ones as owner or administrator only', function () {
    $all = Permission::cases();

    foreach ($all as $permission) {
        expect(RolePermissions::allows(UserRole::Owner, $permission))->toBeTrue();

        if ($permission->isCritical()) {
            foreach ([UserRole::Editor, UserRole::Support, UserRole::Viewer] as $role) {
                expect(RolePermissions::allows($role, $permission))->toBeFalse("{$role->value} / {$permission->value}");
            }
        }
    }
});

it('keeps the access rules in one place and out of forbidden packages', function () {
    $beforeCallbacks = collect(File::allFiles(app_path()))
        ->filter(fn ($file): bool => str_contains($file->getContents(), 'Gate::before('))
        ->map(fn ($file): string => $file->getFilename())
        ->values()
        ->all();

    $activeOnlyGates = collect(File::allFiles(app_path('Filament')))
        ->filter(fn ($file): bool => str_contains($file->getContents(), 'is_active === true'))
        ->map(fn ($file): string => $file->getFilename())
        ->values()
        ->all();

    $roleLiterals = collect(File::allFiles(app_path()))
        ->filter(fn ($file): bool => preg_match("/role\s*(===|==|!==)\s*'(owner|admin|editor|support|viewer)'/", $file->getContents()) === 1)
        ->map(fn ($file): string => $file->getFilename())
        ->values()
        ->all();

    $composer = file_get_contents(base_path('composer.json'));

    expect($beforeCallbacks)->toBe(['GateRegistrar.php'])
        ->and($activeOnlyGates)->toBe([])
        ->and($roleLiterals)->toBe([])
        ->and($composer)->not->toContain('spatie/laravel-permission')->not->toContain('filament-shield');
});
