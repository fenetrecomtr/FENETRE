<?php

use App\Auth\Permission;
use App\Enums\UserRole;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\ManageGeneralSettings;
use App\Filament\Pages\ManageGeoFiles;
use App\Filament\Pages\ManagePwaSettings;
use App\Filament\Pages\ManageSeoSettings;
use App\Filament\Pages\TranslationManager;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Modules\ModuleResource;
use App\Filament\Resources\Plans\PlanResource;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\Installation;
use App\Models\Module;
use App\Models\ModulePrice;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\User;
use App\Services\Dashboard\DashboardLayoutResolver;
use App\Support\Shortcuts\ShortcutRegistry;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;

/*
 * Rol x izin matrisi. Beklentiler `RolePermissions` haritasından DEĞİL, burada elle yazılmış
 * tablolardan gelir: harita kendisine karşı test edilmez (plan §3.1 tablosunun bağımsız kopyası).
 */

beforeEach(fn () => Filament::setCurrentPanel('admin'));

/** Rolün sahip olduğu izinler; Sahip ve Yönetici "tümü / tümü eksi" olarak ifade edilir. */
function grantedPermissions(UserRole $role): array
{
    $ownerOnly = [
        'customers.force_delete', 'plans.force_delete', 'modules.force_delete', 'activity_log.export',
        'signing_keys.view', 'signing_keys.manage', 'ledger.adjust', 'tax_rates.manage', 'api_tokens.view_all',
        'api_tokens.create_for_others', 'api_tokens.revoke_all', 'api_logs.view', 'backups.run', 'settings_general.manage_panel_path',
    ];
    $all = array_map(fn (Permission $permission): string => $permission->value, Permission::cases());

    return match ($role) {
        UserRole::Owner => $all,
        UserRole::Admin => array_values(array_diff($all, $ownerOnly)),
        UserRole::Editor => [
            'dashboard.view', 'customers.view', 'plans.view', 'modules.view',
            'settings_seo.view', 'settings_seo.manage', 'geo_files.view', 'geo_files.manage',
            'translations.view', 'translations.manage',
            'message_templates.view', 'message_templates.update', 'message_templates.preview',
            'notification_center.view', 'dashboard.customize', 'cms_pages.view', 'cms_pages.create',
            'cms_pages.update', 'cms_pages.publish', 'cms_posts.view', 'cms_posts.create', 'cms_posts.update',
            'cms_posts.publish', 'cms_taxonomy.view', 'cms_taxonomy.manage', 'cms_catalog_profiles.view',
            'cms_catalog_profiles.update', 'cms_catalog_profiles.publish', 'cms_menus.view', 'cms_faq.view',
            'cms_faq.manage', 'cms_features.view', 'cms_features.manage', 'cms_media.view', 'cms_media.manage',
            'cms_redirects.view', 'cms_revisions.restore', 'settings_site.view',
        ],
        UserRole::Support => [
            'dashboard.view', 'tickets.view', 'monitoring.view', 'payments.view',
            'customers.view', 'customers.create', 'customers.update', 'customers.export',
            'plans.view', 'modules.view',
            'licenses.view', 'activations.view', 'license_check_logs.view', 'license_module_requests.view',
            'license_module_requests.update', 'releases.view', 'orders.view', 'subscriptions.view', 'payments.sync',
            'refunds.view', 'disputes.view', 'invoices.view', 'ledger.view', 'incidents.view', 'incidents.manage',
            'maintenance_windows.view', 'tickets.create', 'tickets.update', 'tickets.assign', 'tickets.merge',
            'tickets.delete', 'tickets.restore', 'tickets.export', 'support_queues.view', 'support_sla.view',
            'support_canned.manage', 'support_rules.view', 'support_csat.view', 'support_reports.view',
            'message_templates.view', 'message_templates.preview', 'message_log.view',
            'message_suppressions.view', 'notification_center.view', 'dashboard.customize', 'renewals.view',
            'cms_pages.view', 'cms_posts.view', 'cms_forms.view', 'cms_forms.update',
        ],
        UserRole::Viewer => [
            'dashboard.view', 'tickets.view', 'monitoring.view', 'payments.view',
            'customers.view', 'plans.view', 'modules.view',
            'licenses.view', 'activations.view', 'license_module_requests.view', 'releases.view', 'orders.view',
            'subscriptions.view', 'refunds.view', 'disputes.view', 'invoices.view', 'coupons.view', 'incidents.view',
            'maintenance_windows.view', 'support_queues.view', 'support_sla.view', 'support_csat.view',
            'support_reports.view', 'notification_center.view', 'dashboard.customize', 'renewals.view',
            'cms_pages.view', 'cms_posts.view', 'cms_taxonomy.view', 'cms_catalog_profiles.view', 'cms_menus.view',
            'cms_faq.view', 'cms_features.view', 'cms_media.view',
        ],
    };
}

/** @param  array<string, mixed>  $attributes */
function matrixCustomer(array $attributes = []): Customer
{
    return Customer::create(array_merge(['type' => 'organization', 'name' => 'Örnek A.Ş.', 'locale' => 'tr'], $attributes));
}

function userWithRole(UserRole $role): User
{
    return User::factory()->state(['role' => $role])->create();
}

it('grants exactly the documented permissions to each role through the gate', function (UserRole $role) {
    $user = userWithRole($role);
    $granted = grantedPermissions($role);

    foreach (Permission::cases() as $permission) {
        expect(Gate::forUser($user)->allows($permission->value))
            ->toBe(in_array($permission->value, $granted, true), "{$role->value} / {$permission->value}");
    }
})->with(UserRole::cases());

it('lets every role that manages a settings area also view it', function (UserRole $role) {
    $granted = grantedPermissions($role);

    $missingView = collect($granted)
        ->filter(fn (string $permission): bool => str_ends_with($permission, '.manage') || str_ends_with($permission, '.manage_critical'))
        ->map(fn (string $permission): string => explode('.', $permission)[0].'.view')
        ->filter(fn (string $view): bool => Permission::tryFrom($view) !== null)
        ->reject(fn (string $view): bool => in_array($view, $granted, true))
        ->all();

    expect($missingView)->toBe([]);
})->with(UserRole::cases());

it('denies every permission to an inactive account whatever its role', function (UserRole $role) {
    $user = User::factory()->state(['role' => $role, 'is_active' => false])->create();

    foreach (Permission::cases() as $permission) {
        expect(Gate::forUser($user)->allows($permission->value))->toBeFalse("{$role->value} / {$permission->value}");
    }
})->with(UserRole::cases());

/**
 * Politika yetenekleri: [model oluşturucu, yetenek, gereken izin]. Alt kayıtlar ebeveynin iznine bağlıdır.
 *
 * @return list<array{string, Closure, string, string}> [ad, kayıt, yetenek, izin]
 */
function policyExpectations(): array
{
    $customer = fn (): Customer => matrixCustomer();
    $trashedCustomer = fn (): Customer => tap(matrixCustomer())->delete();
    $plan = fn (): Plan => Plan::create(['code' => 'plan-'.str()->random(6), 'name' => ['tr' => 'Plan']]);
    $trashedPlan = fn (): Plan => tap($plan())->delete();
    $module = fn (): Module => Module::create(['key' => 'mod-'.str()->random(6), 'name' => ['tr' => 'Modül']]);
    $trashedModule = fn (): Module => tap($module())->delete();

    return [
        ['customer', $customer, 'view', 'customers.view'],
        ['customer', $customer, 'update', 'customers.update'],
        ['customer', $customer, 'delete', 'customers.delete'],
        ['customer', $trashedCustomer, 'restore', 'customers.restore'],
        ['customer', $trashedCustomer, 'forceDelete', 'customers.force_delete'],
        ['contact', fn (): CustomerContact => $customer()->contacts()->create(['name' => 'Kişi']), 'update', 'customers.update'],
        ['contact', fn (): CustomerContact => $customer()->contacts()->create(['name' => 'Kişi']), 'delete', 'customers.update'],
        ['installation', fn (): Installation => $customer()->installations()->create(['label' => 'Canlı', 'domain' => 'example.test']), 'update', 'customers.update'],
        ['installation', fn (): Installation => $customer()->installations()->create(['label' => 'Canlı', 'domain' => 'example.test']), 'delete', 'customers.delete'],
        ['plan', $plan, 'view', 'plans.view'],
        ['plan', $plan, 'update', 'plans.update'],
        ['plan', $plan, 'delete', 'plans.delete'],
        ['plan', $trashedPlan, 'restore', 'plans.restore'],
        ['plan', $trashedPlan, 'forceDelete', 'plans.force_delete'],
        ['plan price', fn (): PlanPrice => $plan()->prices()->create(['currency' => 'TRY', 'billing_period' => 'monthly', 'amount' => '10.0000']), 'update', 'plans.update'],
        ['plan price', fn (): PlanPrice => $plan()->prices()->create(['currency' => 'TRY', 'billing_period' => 'monthly', 'amount' => '10.0000']), 'delete', 'plans.update'],
        ['module', $module, 'view', 'modules.view'],
        ['module', $module, 'update', 'modules.update'],
        ['module', $module, 'delete', 'modules.delete'],
        ['module', $trashedModule, 'restore', 'modules.restore'],
        ['module', $trashedModule, 'forceDelete', 'modules.force_delete'],
        ['module price', fn (): ModulePrice => $module()->prices()->create(['currency' => 'TRY', 'billing_period' => 'monthly', 'amount' => '10.0000']), 'update', 'modules.update'],
    ];
}

it('maps every policy ability to its permission for each role', function (UserRole $role) {
    $user = userWithRole($role);
    $granted = grantedPermissions($role);

    foreach (policyExpectations() as [$name, $make, $ability, $permission]) {
        expect(Gate::forUser($user)->allows($ability, $make()))
            ->toBe(in_array($permission, $granted, true), "{$role->value} / {$name} / {$ability}");
    }
})->with(UserRole::cases());

it('checks create and bulk abilities against the resource permissions', function (UserRole $role) {
    $user = userWithRole($role);
    $granted = grantedPermissions($role);
    $gate = Gate::forUser($user);

    $expected = [
        [Customer::class, 'viewAny', 'customers.view'],
        [Customer::class, 'create', 'customers.create'],
        [Customer::class, 'deleteAny', 'customers.delete'],
        [Customer::class, 'restoreAny', 'customers.restore'],
        [Customer::class, 'forceDeleteAny', 'customers.force_delete'],
        [Plan::class, 'viewAny', 'plans.view'],
        [Plan::class, 'create', 'plans.create'],
        [Module::class, 'viewAny', 'modules.view'],
        [Module::class, 'create', 'modules.create'],
        [PlanPrice::class, 'create', 'plans.update'],
        [ModulePrice::class, 'create', 'modules.update'],
        [CustomerContact::class, 'create', 'customers.update'],
        [Installation::class, 'create', 'customers.update'],
    ];

    foreach ($expected as [$model, $ability, $permission]) {
        expect($gate->allows($ability, $model))->toBe(in_array($permission, $granted, true), "{$role->value} / {$model} / {$ability}");
    }
})->with(UserRole::cases());

it('opens each page only to the roles that may view it', function (UserRole $role, array $pages) {
    $this->actingAs(userWithRole($role));

    foreach ($pages as $page => $allowed) {
        expect($page::canAccess())->toBe($allowed, "{$role->value} / {$page}");
    }
})->with([
    'owner' => [UserRole::Owner, [Dashboard::class => true, ManageGeneralSettings::class => true, ManageSeoSettings::class => true, ManageGeoFiles::class => true, ManagePwaSettings::class => true, TranslationManager::class => true]],
    'admin' => [UserRole::Admin, [Dashboard::class => true, ManageGeneralSettings::class => true, ManageSeoSettings::class => true, ManageGeoFiles::class => true, ManagePwaSettings::class => true, TranslationManager::class => true]],
    'editor' => [UserRole::Editor, [Dashboard::class => true, ManageGeneralSettings::class => false, ManageSeoSettings::class => true, ManageGeoFiles::class => true, ManagePwaSettings::class => false, TranslationManager::class => true]],
    'support' => [UserRole::Support, [Dashboard::class => true, ManageGeneralSettings::class => false, ManageSeoSettings::class => false, ManageGeoFiles::class => false, ManagePwaSettings::class => false, TranslationManager::class => false]],
    'viewer' => [UserRole::Viewer, [Dashboard::class => true, ManageGeneralSettings::class => false, ManageSeoSettings::class => false, ManageGeoFiles::class => false, ManagePwaSettings::class => false, TranslationManager::class => false]],
]);

it('shows each dashboard widget only to the roles that may view its data', function (UserRole $role, array $visible, array $hidden) {
    $user = userWithRole($role);
    $this->actingAs($user);

    $keys = array_map(fn ($placement) => $placement->key, app(DashboardLayoutResolver::class)->resolve($user));

    expect($keys)->toContain(...$visible)
        ->and(array_intersect($keys, $hidden))->toBeEmpty();
})->with([
    'owner' => [UserRole::Owner, ['customer_stats', 'monitoring_summary', 'support_queue', 'revenue_stats', 'recent_activity'], []],
    'admin' => [UserRole::Admin, ['customer_stats', 'monitoring_summary', 'support_queue', 'revenue_stats', 'recent_activity'], []],
    'editor' => [UserRole::Editor, ['customer_stats'], ['monitoring_summary', 'support_queue', 'revenue_stats', 'recent_activity']],
    'support' => [UserRole::Support, ['customer_stats', 'monitoring_summary', 'support_queue', 'revenue_stats'], ['recent_activity']],
    'viewer' => [UserRole::Viewer, ['customer_stats', 'monitoring_summary', 'support_queue', 'revenue_stats'], ['recent_activity']],
]);

it('hides unauthorized resources from access checks and global search', function () {
    $inactive = User::factory()->owner()->inactive()->create();
    $this->actingAs($inactive);

    foreach ([CustomerResource::class, PlanResource::class, ModuleResource::class] as $resource) {
        expect($resource::canViewAny())->toBeFalse()
            ->and($resource::canGloballySearch())->toBeFalse()
            ->and($resource::canAccess())->toBeFalse();
    }
});

it('offers global search results and navigation shortcuts only for permitted areas', function () {
    matrixCustomer(['name' => 'Aranabilir Müşteri']);

    $this->actingAs(userWithRole(UserRole::Viewer));

    expect(CustomerResource::canGloballySearch())->toBeTrue()
        ->and(CustomerResource::getGlobalSearchResults('Aranabilir'))->toHaveCount(1)
        ->and(collect(CustomerResource::getGlobalSearchResults('Aranabilir'))->first()->actions)->toBeEmpty();

    $shortcuts = fn (): array => ShortcutRegistry::all()->pluck('id')->all();

    expect($shortcuts())->toContain('go-dashboard', 'go-customers')->not->toContain('go-settings');

    $this->actingAs(userWithRole(UserRole::Admin));

    expect($shortcuts())->toContain('go-settings');
});
