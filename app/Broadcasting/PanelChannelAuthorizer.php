<?php

namespace App\Broadcasting;

use App\Auth\Permission;
use App\Models\User;
use App\Support\Dashboard\DashboardDomain;

/**
 * Özel kanal yetkisi: `panel.{alan}` kanalına yalnız o alanın verisini görme izni olan, etkin yöneticiler abone olur.
 * Kanallar yalnız "değişti" sinyali taşır; veri yenilemede sunucuda yeniden yetkilendirilir.
 */
final class PanelChannelAuthorizer
{
    /** Alanın kanalına abone olmak için gereken izin. */
    public static function permissionFor(DashboardDomain $domain): Permission
    {
        return match ($domain) {
            DashboardDomain::Customers => Permission::CustomersView,
            DashboardDomain::Licenses => Permission::LicensesView,
            DashboardDomain::Renewals => Permission::RenewalsView,
            DashboardDomain::Payments => Permission::PaymentsView,
            DashboardDomain::Support => Permission::TicketsView,
            DashboardDomain::Monitoring => Permission::MonitoringView,
            DashboardDomain::ModuleRequests => Permission::LicenseModuleRequestsView,
            DashboardDomain::Security => Permission::SecurityAlertsView,
            DashboardDomain::Activity => Permission::ActivityLogView,
            DashboardDomain::Content => Permission::CmsPagesView,
        };
    }

    /** Kullanıcı bu alan kanalına abone olabilir mi? (Pasif hesapta `hasPermission` zaten false döner.) */
    public static function canJoin(User $user, DashboardDomain $domain): bool
    {
        return $user->hasPermission(self::permissionFor($domain));
    }

    /** Kullanıcının kendi bildirim kanalı: yalnız kendi kimliği (katı sayısal eşleşme; `1abc` kabul edilmez) ve etkin hesap. */
    public static function canJoinUserChannel(User $user, int|string $id): bool
    {
        return $user->is_active && ctype_digit((string) $id) && (string) $user->getKey() === (string) $id;
    }

    /**
     * Kullanıcının abone olabileceği alan kanalı adları (istemciye bildirilir; yetki yine kanal başına doğrulanır).
     *
     * @return list<string>
     */
    public static function channelsFor(User $user): array
    {
        return array_values(array_map(
            fn (DashboardDomain $domain): string => $domain->channel(),
            array_filter(DashboardDomain::cases(), fn (DashboardDomain $domain): bool => self::canJoin($user, $domain)),
        ));
    }
}
