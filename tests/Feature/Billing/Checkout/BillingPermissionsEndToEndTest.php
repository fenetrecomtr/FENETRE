<?php

use App\Auth\Permission;
use App\Auth\RolePermissions;
use App\Enums\Billing\InvoiceSeries;
use App\Enums\Billing\InvoiceStatus;
use App\Enums\Billing\OrderStatus;
use App\Enums\UserRole;
use App\Filament\Pages\Billing\ManageBillingSettings;
use App\Models\Billing\Coupon;
use App\Models\Billing\Invoice;
use App\Models\Billing\LedgerEntry;
use App\Models\Billing\Order;
use App\Models\Billing\Payment;
use App\Models\Billing\PaymentDispute;
use App\Models\Billing\PaymentEvent;
use App\Models\Billing\Refund;
use App\Models\Billing\Subscription;
use App\Models\Billing\TaxRate;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/*
| Faturalama ve defter izinlerinin uçtan uca kullanımı: her izin gerçek bir politika yeteneğine (veya sayfa/eylem kapısına)
| bağlıdır ve her rol için yetenek sonucu `RolePermissions` tablosuyla BİREBİR örtüşür. Politika, izin tablosundan sapamaz;
| izin tanımlı ama hiçbir yüzeyde kullanılmıyorsa aşağıdaki "bağlanmamış" listesinde açıkça görünür.
*/

/**
 * İzin değeri => [izin değeri, yetenek, konu üreticisi]. Konu, yeteneğin durum kurallarını sağlayan bir kayıt veya sınıf adıdır.
 *
 * @return array<string, array{0: string, 1: string, 2: Closure}>
 */
function billingPermissionSurfaces(): array
{
    return [
        'orders.view' => ['orders.view', 'viewAny', fn () => Order::class],
        'orders.create' => ['orders.create', 'create', fn () => Order::class],
        'orders.update' => ['orders.update', 'update', fn () => Order::factory()->status(OrderStatus::Pending)->create()],
        'orders.cancel' => ['orders.cancel', 'cancel', fn () => Order::factory()->status(OrderStatus::Pending)->create()],
        'subscriptions.view' => ['subscriptions.view', 'viewAny', fn () => Subscription::class],
        'subscriptions.update' => ['subscriptions.update', 'update', fn () => Subscription::factory()->create()],
        'subscriptions.cancel' => ['subscriptions.cancel', 'cancel', fn () => Subscription::factory()->create()],
        'subscriptions.adjust' => ['subscriptions.adjust', 'adjust', fn () => Subscription::factory()->create()],
        'payments.view' => ['payments.view', 'viewAny', fn () => Payment::class],
        'payments.sync' => ['payments.sync', 'sync', fn () => Payment::factory()->succeeded()->create()],
        'payments.refund' => ['payments.refund', 'refund', fn () => Payment::factory()->succeeded()->create()],
        'payments.record_manual' => ['payments.record_manual', 'recordManual', fn () => Payment::class],
        'refunds.view' => ['refunds.view', 'viewAny', fn () => Refund::class],
        'disputes.view' => ['disputes.view', 'viewAny', fn () => PaymentDispute::class],
        'disputes.update' => ['disputes.update', 'update', fn () => PaymentDispute::factory()->create()],
        'invoices.view' => ['invoices.view', 'viewAny', fn () => Invoice::class],
        'invoices.create' => ['invoices.create', 'create', fn () => Invoice::class],
        'invoices.update' => ['invoices.update', 'update', fn () => Invoice::factory()->create(['status' => InvoiceStatus::Draft])],
        'invoices.void' => ['invoices.void', 'void', fn () => Invoice::factory()->issuedWithLine()->create(['series' => InvoiceSeries::Invoice])],
        'invoices.credit_note' => ['invoices.credit_note', 'issueCreditNote', fn () => Invoice::factory()->issuedWithLine()->create(['series' => InvoiceSeries::Invoice])],
        'invoices.link_legal_document' => ['invoices.link_legal_document', 'linkLegalDocument', fn () => Invoice::factory()->issuedWithLine()->create()],
        'coupons.view' => ['coupons.view', 'viewAny', fn () => Coupon::class],
        'coupons.create' => ['coupons.create', 'create', fn () => Coupon::class],
        'coupons.update' => ['coupons.update', 'update', fn () => Coupon::factory()->create()],
        'coupons.delete' => ['coupons.delete', 'delete', fn () => Coupon::factory()->create()],
        'billing_events.view' => ['billing_events.view', 'viewAny', fn () => PaymentEvent::class],
        'billing_events.reprocess' => ['billing_events.reprocess', 'reprocess', fn () => PaymentEvent::factory()->create()],
        'ledger.view' => ['ledger.view', 'viewAny', fn () => LedgerEntry::class],
        'ledger.adjust' => ['ledger.adjust', 'adjust', fn () => LedgerEntry::class],
        'tax_rates.view' => ['tax_rates.view', 'viewAny', fn () => TaxRate::class],
        'tax_rates.manage' => ['tax_rates.manage', 'create', fn () => TaxRate::class],
    ];
}

dataset('permission surfaces', fn () => billingPermissionSurfaces());

it('answers every billing and ledger ability exactly as the role table says, for every role', function (string $permission, string $ability, Closure $subject) {
    $target = $subject();
    $enum = Permission::from($permission);

    foreach (UserRole::cases() as $role) {
        $user = User::factory()->create(['role' => $role]);

        expect(Gate::forUser($user)->allows($ability, $target))
            ->toBe(RolePermissions::allows($role, $enum), "{$permission} / {$ability} / {$role->value}");
    }
})->with('permission surfaces');

it('gates the billing settings page and the export/read-only surfaces by their permissions', function () {
    foreach (UserRole::cases() as $role) {
        $this->actingAs(User::factory()->create(['role' => $role]));

        expect(ManageBillingSettings::canAccess())->toBe(RolePermissions::allows($role, Permission::SettingsBillingView))
            ->and(Gate::allows(Permission::LedgerExport->value))->toBe(RolePermissions::allows($role, Permission::LedgerExport))
            ->and(Gate::allows(Permission::InvoicesExport->value))->toBe(RolePermissions::allows($role, Permission::InvoicesExport))
            ->and(Gate::allows(Permission::SettingsBillingManage->value))->toBe(RolePermissions::allows($role, Permission::SettingsBillingManage));
    }
});

it('lists the billing and ledger permissions that no surface uses yet', function () {
    $groups = ['orders', 'subscriptions', 'payments', 'refunds', 'disputes', 'invoices', 'coupons', 'billing_events', 'ledger', 'tax_rates', 'settings_billing'];
    $source = '';
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path())) as $file) {
        if ($file->isFile() && $file->getExtension() === 'php' && ! str_contains($file->getPathname(), '/app/Auth/')) {
            $source .= file_get_contents($file->getPathname());
        }
    }

    $unwired = collect(Permission::cases())
        ->filter(fn (Permission $permission) => in_array($permission->group(), $groups, true))
        ->reject(fn (Permission $permission) => preg_match('/Permission::'.$permission->name.'\b/', $source) === 1)
        ->reject(fn (Permission $permission) => in_array($permission->value, array_keys(billingPermissionSurfaces()), true))
        ->map(fn (Permission $permission) => $permission->value)
        ->values()
        ->all();

    // Tanımlı ama hiçbir politika/eylem/sayfa tarafından kullanılmayan izinler: bağlanınca bu liste daralır ve test güncellenir.
    expect($unwired)->toBe([]);
});
