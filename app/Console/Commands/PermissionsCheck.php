<?php

namespace App\Console\Commands;

use App\Auth\Concerns\AuthorizesByPermission;
use App\Auth\Concerns\AuthorizesWidgetByPermission;
use App\Auth\Permission;
use App\Auth\RolePermissions;
use App\Enums\UserRole;
use App\Policies\PermissionPolicy;
use Filament\Facades\Filament;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use ReflectionClass;

/**
 * Yetki kataloğunun tutarlılığını denetler (CI kapısı): her Resource modelinin politikası, her sayfa ve
 * bileşenin izin kapısı, izin değerlerinin biçimi ve benzersizliği, kimsede bulunmayan veya hiçbir yerde
 * uygulanmayan ("ölü") izin olmaması. Sorun varsa hata koduyla çıkar.
 */
class PermissionsCheck extends Command
{
    protected $signature = 'permissions:check';

    protected $description = 'Resource politikalarını, sayfa/bileşen izin kapılarını ve ölü izinleri denetler';

    public function handle(): int
    {
        Filament::setCurrentPanel('admin');

        $issues = [
            ...$this->resourcesWithoutPolicy(),
            ...$this->ungated(Filament::getCurrentPanel()->getPages(), AuthorizesByPermission::class, 'sayfa'),
            ...$this->ungated(Filament::getCurrentPanel()->getWidgets(), AuthorizesWidgetByPermission::class, 'bileşen'),
            ...$this->malformedValues(),
            ...$this->unassignedPermissions(),
            ...$this->deadPermissions(),
        ];

        if ($issues === []) {
            $this->info('Yetki kataloğu tutarlı.');

            return self::SUCCESS;
        }

        foreach ($issues as $issue) {
            $this->error($issue);
        }

        return self::FAILURE;
    }

    /** @return list<string> */
    private function resourcesWithoutPolicy(): array
    {
        $issues = [];

        foreach (Filament::getCurrentPanel()->getResources() as $resource) {
            if (Gate::getPolicyFor($resource::getModel()) === null) {
                $issues[] = "Resource politikasız: {$resource}";
            }
        }

        return $issues;
    }

    /**
     * @param  array<int, class-string>  $classes
     * @param  class-string  $trait
     * @return list<string>
     */
    private function ungated(array $classes, string $trait, string $kind): array
    {
        return collect($classes)
            ->reject(fn (string $class): bool => in_array($trait, class_uses_recursive($class), true))
            ->map(fn (string $class): string => "İzin kapısı olmayan {$kind}: {$class}")
            ->values()
            ->all();
    }

    /** @return list<string> */
    private function malformedValues(): array
    {
        $values = array_map(fn (Permission $permission): string => $permission->value, Permission::cases());

        $issues = collect($values)
            ->reject(fn (string $value): bool => preg_match('/^[a-z_]+\.[a-z_]+$/', $value) === 1)
            ->map(fn (string $value): string => "Biçimi bozuk izin: {$value}")
            ->values()
            ->all();

        return count(array_unique($values)) === count($values) ? $issues : [...$issues, 'Yinelenen izin değeri var.'];
    }

    /**
     * Sahip her izne sahip olmalıdır; haritada Sahip'e verilmeyen izin yazım hatasıdır.
     *
     * @return list<string>
     */
    private function unassignedPermissions(): array
    {
        return collect(Permission::cases())
            ->reject(fn (Permission $permission): bool => RolePermissions::allows(UserRole::Owner, $permission))
            ->map(fn (Permission $permission): string => "Sahip'te bulunmayan izin: {$permission->value}")
            ->values()
            ->all();
    }

    /** @return list<string> */
    private function deadPermissions(): array
    {
        $sources = collect(File::allFiles(app_path()))
            ->reject(fn ($file): bool => in_array($file->getFilename(), ['Permission.php', 'RolePermissions.php'], true))
            ->map(fn ($file): string => $file->getContents())
            ->implode("\n");

        return collect(Permission::cases())
            ->reject(fn (Permission $permission): bool => str_contains($sources, 'Permission::'.$permission->name)
                || $this->coveredByPolicyGroup($permission))
            ->map(fn (Permission $permission): string => "Ölü izin (hiçbir yerde uygulanmıyor): {$permission->value}")
            ->values()
            ->all();
    }

    /**
     * Grubun `PermissionPolicy` alt sınıfı izni uyguluyorsa ölü sayılmaz: standart eylemler varsayılan eşlemeyle,
     * özel eylemler (`revealKey`, `void` ...) politikanın `$actions` eşlemesiyle ya da `can($user, 'eylem')` çağrısıyla uygulanır.
     */
    private function coveredByPolicyGroup(Permission $permission): bool
    {
        return collect(File::allFiles(app_path('Policies')))
            ->map(fn ($file): string => 'App\\Policies\\'.$file->getBasename('.php'))
            ->filter(fn (string $class): bool => is_subclass_of($class, PermissionPolicy::class) && ! (new ReflectionClass($class))->isAbstract())
            ->contains(fn (string $class): bool => $this->policyEnforces(app($class), $permission));
    }

    private function policyEnforces(PermissionPolicy $policy, Permission $permission): bool
    {
        $reflection = new ReflectionClass($policy);

        if ($reflection->getMethod('group')->invoke($policy) !== $permission->group()) {
            return false;
        }

        $mapped = $reflection->getProperty('actions')->getValue($policy);
        $literal = "'{$permission->action()}'";

        return in_array($permission->action(), ['view', 'create', 'update', 'delete', 'restore', 'force_delete'], true)
            || in_array($permission->action(), $mapped, true)
            || str_contains((string) file_get_contents($reflection->getFileName()), $literal);
    }
}
