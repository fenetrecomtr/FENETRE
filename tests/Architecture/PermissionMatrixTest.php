<?php

use App\Auth\Permission;
use App\Auth\RolePermissions;
use App\Enums\UserRole;

/*
| Rol x izin matrisi beklentileri (tablo testi). Sahip her şeye sahiptir; Yönetici yalnız Sahip'e ayrılmış izinler hariç her şeye;
| Editör içerik ve çeviri yönetir, kayıtlara salt okunur bakar; Destek müşteri/bilet işler, ayar ve yetki yönetimine dokunmaz;
| Görüntüleyici yalnız görüntüler. Kritik izinler yalnız Sahip ve Yönetici'dedir.
*/

/** Yalnız Sahip'in sahip olduğu izinler (bilinçli liste; değişirse test bilinçli güncellenir). */
const OWNER_ONLY_PERMISSIONS = [
    'activity_log.export', 'customers.force_delete', 'plans.force_delete', 'modules.force_delete',
    'signing_keys.view', 'signing_keys.manage', 'ledger.adjust', 'tax_rates.manage',
    'api_tokens.view_all', 'api_tokens.create_for_others', 'api_tokens.revoke_all', 'api_logs.view', 'backups.run',
    'settings_general.manage_panel_path',
];

/** @return list<string> */
function permissionValues(UserRole $role): array
{
    return array_map(fn (Permission $permission): string => $permission->value, RolePermissions::for($role));
}

/** @return list<string> */
function allPermissionValues(): array
{
    return array_map(fn (Permission $permission): string => $permission->value, Permission::cases());
}

it('gives the Owner every permission', function () {
    expect(permissionValues(UserRole::Owner))->toEqualCanonicalizing(allPermissionValues());
});

it('gives the Admin every permission except exactly the Owner-only ones', function () {
    expect(array_values(array_diff(allPermissionValues(), permissionValues(UserRole::Admin))))->toEqualCanonicalizing(OWNER_ONLY_PERMISSIONS);
});

it('keeps every non-Owner role a subset of the Admin role', function (UserRole $role) {
    expect(array_values(array_diff(permissionValues($role), permissionValues(UserRole::Admin))))->toBe([]);
})->with([UserRole::Editor, UserRole::Support, UserRole::Viewer]);

it('lets only the Owner and Admin hold critical permissions', function () {
    foreach (Permission::cases() as $permission) {
        if (! $permission->isCritical()) {
            continue;
        }

        foreach ([UserRole::Editor, UserRole::Support, UserRole::Viewer] as $role) {
            expect(RolePermissions::allows($role, $permission))->toBeFalse("{$role->value} kritik izne sahip: {$permission->value}");
        }

        expect(RolePermissions::allows(UserRole::Admin, $permission) || in_array($permission->value, OWNER_ONLY_PERMISSIONS, true))->toBeTrue();
    }
});

it('limits the Viewer to viewing actions', function () {
    $actions = array_unique(array_map(fn (Permission $permission): string => $permission->action(), RolePermissions::for(UserRole::Viewer)));

    expect(array_values(array_diff($actions, ['view', 'customize'])))->toBe([]);
});

it('keeps the Editor away from destructive, export and critical actions', function () {
    foreach (RolePermissions::for(UserRole::Editor) as $permission) {
        expect($permission->action())->not->toBeIn(['delete', 'force_delete', 'export', 'manage_critical'], $permission->value);
    }
});

it('keeps the Editor read-only on customers, plans and modules', function (string $group) {
    $actions = array_map(fn (Permission $permission): string => $permission->action(), array_filter(RolePermissions::for(UserRole::Editor), fn (Permission $permission): bool => $permission->group() === $group));

    expect(array_values($actions))->toBe(['view']);
})->with(['customers', 'plans', 'modules']);

it('keeps Support away from identity, secrets, configuration and platform operations', function (string $group) {
    $held = array_filter(RolePermissions::for(UserRole::Support), fn (Permission $permission): bool => $permission->group() === $group);

    expect(array_map(fn (Permission $permission): string => $permission->value, $held))->toBe([]);
})->with([
    'users', 'signing_keys', 'settings_general', 'settings_billing', 'settings_mail', 'settings_sms',
    'settings_site', 'settings_seo', 'settings_pwa', 'api_tokens', 'webhooks', 'api_logs',
    'backups', 'system_health', 'tax_rates', 'billing_events', 'monitoring_settings', 'activity_log',
    'translations', 'geo_files', 'cms_redirects',
]);

it('lets Support work tickets and customers but not change the catalog or licenses', function () {
    $support = permissionValues(UserRole::Support);

    expect($support)->toContain('tickets.view', 'tickets.update', 'tickets.assign', 'customers.view', 'customers.update')
        ->and($support)->not->toContain('plans.update', 'modules.update', 'licenses.update', 'licenses.create', 'releases.publish', 'tickets.anonymize');
});

it('lets the Editor manage content and translations', function () {
    expect(permissionValues(UserRole::Editor))->toContain('cms_pages.publish', 'cms_posts.publish', 'translations.manage', 'settings_seo.manage', 'cms_media.manage')
        ->and(permissionValues(UserRole::Editor))->not->toContain('users.view', 'licenses.view', 'orders.view', 'invoices.view', 'tickets.view');
});

it('lets every role open the dashboard and the notification center', function (UserRole $role) {
    expect(permissionValues($role))->toContain('dashboard.view', 'notification_center.view');
})->with(UserRole::cases());

it('assigns every permission to the Owner and to at least one other role, or lists it as Owner-only', function () {
    $held = array_merge(...array_map(permissionValues(...), [UserRole::Admin, UserRole::Editor, UserRole::Support, UserRole::Viewer]));

    foreach (allPermissionValues() as $value) {
        expect(in_array($value, $held, true) || in_array($value, OWNER_ONLY_PERMISSIONS, true))->toBeTrue("Hiçbir role verilmeyen izin: {$value}");
    }
});

it('never lists a permission twice for the same role', function (UserRole $role) {
    $values = permissionValues($role);

    expect($values)->toHaveCount(count(array_unique($values)));
})->with(UserRole::cases());
