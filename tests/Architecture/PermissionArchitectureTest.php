<?php

use App\Auth\Concerns\AuthorizesByPermission;
use App\Auth\Concerns\AuthorizesWidgetByPermission;
use App\Auth\Concerns\GuardsSettingsPage;
use App\Auth\Permission;
use App\Policies\PermissionPolicy;
use Filament\Pages\Page;
use Filament\Resources\Pages\Page as ResourcePage;
use Filament\Resources\Resource;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Tests\Support\ProjectFiles;

/*
| Yetki mimarisi: panelde yetkisiz yüzey kalmaz. Her Resource bir politikaya, her sayfa ve bileşen bir izin kapısına bağlıdır;
| kaynak dosya taraması `permissions:check`'in yalnız panele kayıtlı sınıflara baktığı boşluğu kapatır (kayıtsız ama erişilebilir sınıflar).
*/

/**
 * `app/Filament` altındaki somut sınıflar (dosya yolundan ad alanına çevrilir).
 *
 * @return list<class-string>
 */
function filamentClasses(): array
{
    $classes = [];

    foreach (ProjectFiles::in(['app/Filament'], ['php']) as $file) {
        $class = 'App\\'.str_replace(['app/', '/', '.php'], ['', '\\', ''], $file);

        if (class_exists($class) && ! (new ReflectionClass($class))->isAbstract()) {
            $classes[] = $class;
        }
    }

    return $classes;
}

/** Sınıfın izin kapısı: yetki özelliklerinden biri ya da uygulama içinde ezilmiş kapı yöntemi. */
function hasPermissionGate(string $class, string $method, array $traits): bool
{
    if (array_intersect($traits, class_uses_recursive($class)) !== []) {
        return true;
    }

    return method_exists($class, $method) && str_starts_with((new ReflectionMethod($class, $method))->getDeclaringClass()->getName(), 'App\\');
}

it('scans a meaningful number of Filament classes', function () {
    expect(count(filamentClasses()))->toBeGreaterThan(100);
});

it('binds every Resource model to a permission-based policy', function () {
    $offenders = [];

    foreach (filamentClasses() as $class) {
        if (! is_subclass_of($class, Resource::class)) {
            continue;
        }

        $policy = Gate::getPolicyFor($class::getModel());

        if ($policy === null || ! ($policy instanceof PermissionPolicy || str_contains((string) file_get_contents((new ReflectionClass($policy))->getFileName()), 'Permission::'))) {
            $offenders[] = $class;
        }
    }

    expect($offenders)->toBe([], 'İzne bağlı politikası olmayan Resource');
});

it('gates every non-resource page behind a permission', function () {
    $offenders = [];

    foreach (filamentClasses() as $class) {
        // Resource sayfaları ve kimlik doğrulama sayfaları Resource politikasından/oturumdan yetki alır.
        if (! is_subclass_of($class, Page::class) || is_subclass_of($class, ResourcePage::class) || str_starts_with($class, 'App\\Filament\\Pages\\Auth\\')) {
            continue;
        }

        if (! hasPermissionGate($class, 'canAccess', [AuthorizesByPermission::class, GuardsSettingsPage::class])) {
            $offenders[] = $class;
        }
    }

    expect($offenders)->toBe([], 'İzin kapısı olmayan sayfa');
});

it('gates every widget behind a permission', function () {
    $offenders = [];

    foreach (filamentClasses() as $class) {
        if (! is_subclass_of($class, Widget::class)) {
            continue;
        }

        if (! hasPermissionGate($class, 'canView', [AuthorizesWidgetByPermission::class])) {
            $offenders[] = $class;
        }
    }

    expect($offenders)->toBe([], 'İzin kapısı olmayan bileşen');
});

it('passes the permissions:check command', function () {
    $exit = Artisan::call('permissions:check');

    expect($exit)->toBe(0)->and(Artisan::output())->toContain('Yetki kataloğu tutarlı.');
});

it('has a translated group and action label for every permission in every language', function (string $locale) {
    $missing = [];

    foreach (Permission::cases() as $permission) {
        foreach (['groups.'.$permission->group(), 'actions.'.$permission->action()] as $key) {
            if (trim((string) trans('permissions.'.$key, [], $locale)) === '' || trans('permissions.'.$key, [], $locale) === 'permissions.'.$key) {
                $missing[$key] = true;
            }
        }
    }

    expect(array_keys($missing))->toBe([], "{$locale}: çevirisi olmayan izin grubu/eylemi");
})->with(['tr', 'en', 'de', 'fr', 'nl']);

it('declares only well-formed, unique permission values of group.action form', function () {
    $values = array_map(fn (Permission $permission): string => $permission->value, Permission::cases());

    expect($values)->toHaveCount(count(array_unique($values)));

    foreach ($values as $value) {
        expect($value)->toMatch('/^[a-z_]+\.[a-z_]+$/');
    }
});
