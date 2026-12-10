<?php

namespace App\Auth;

use App\Enums\UserRole;

/**
 * Rol başına izin haritası: yetkinin tek kaynağı. Sahip tüm izinlere `Gate::before` ile de sahiptir;
 * buradaki liste testlerde ve arayüzde "bu rol neleri yapabilir" sorusunun cevabıdır.
 */
final class RolePermissions
{
    /**
     * Yalnızca Sahip'te bulunan izinler: kalıcı silme, etkinlik günlüğü dışa aktarma, imza anahtarlarını görme ve yönetme,
     * tüm API jetonlarını görme/iptal etme ve başkası adına jeton üretme, API günlüklerini görme, deftere düzeltme kaydı,
     * vergi oranı yönetimi, elle yedek alma ve panel adresini değiştirme.
     */
    private const OWNER_ONLY = [
        Permission::ActivityLogExport,
        Permission::CustomersForceDelete,
        Permission::PlansForceDelete,
        Permission::ModulesForceDelete,
        Permission::SigningKeysView,
        Permission::SigningKeysManage,
        Permission::LedgerAdjust,
        Permission::TaxRatesManage,
        Permission::ApiTokensViewAll,
        Permission::ApiTokensCreateForOthers,
        Permission::ApiTokensRevokeAll,
        Permission::ApiLogsView,
        Permission::BackupsRun,
        Permission::SettingsPanelPathManage,
    ];

    /** @var array<string, list<Permission>> */
    private static array $cache = [];

    /** @return list<Permission> */
    public static function for(UserRole $role): array
    {
        return self::$cache[$role->value] ??= match ($role) {
            UserRole::Owner => Permission::cases(),
            UserRole::Admin => array_values(array_filter(
                Permission::cases(),
                fn (Permission $permission): bool => ! in_array($permission, self::OWNER_ONLY, true),
            )),
            UserRole::Editor => [
                Permission::DashboardView,
                Permission::CustomersView,
                Permission::PlansView,
                Permission::ModulesView,
                Permission::SettingsSeoView,
                Permission::SettingsSeoManage,
                Permission::GeoFilesView,
                Permission::GeoFilesManage,
                Permission::TranslationsView,
                Permission::TranslationsManage,
                // İletişim ve geliştirici altyapısı (W7): e-posta, SMS, şablonlar, günlük, API, webhook
                Permission::MessageTemplatesView,
                Permission::MessageTemplatesUpdate,
                Permission::MessageTemplatesPreview,
                Permission::NotificationCenterView,
                // Kontrol paneli gerçek veri ve güvenlik uyarıları (W-D)
                Permission::DashboardCustomize,
                // İçerik yönetimi ve genel site (W5)
                Permission::CmsPagesView,
                Permission::CmsPagesCreate,
                Permission::CmsPagesUpdate,
                Permission::CmsPagesPublish,
                Permission::CmsPostsView,
                Permission::CmsPostsCreate,
                Permission::CmsPostsUpdate,
                Permission::CmsPostsPublish,
                Permission::CmsTaxonomyView,
                Permission::CmsTaxonomyManage,
                Permission::CmsCatalogProfilesView,
                Permission::CmsCatalogProfilesUpdate,
                Permission::CmsCatalogProfilesPublish,
                Permission::CmsMenusView,
                Permission::CmsFaqView,
                Permission::CmsFaqManage,
                Permission::CmsFeaturesView,
                Permission::CmsFeaturesManage,
                Permission::CmsMediaView,
                Permission::CmsMediaManage,
                Permission::CmsRedirectsView,
                Permission::CmsRevisionsRestore,
                Permission::SettingsSiteView,
            ],
            UserRole::Support => [
                Permission::DashboardView,
                Permission::TicketsView,
                Permission::MonitoringView,
                Permission::PaymentsView,
                Permission::CustomersView,
                Permission::CustomersCreate,
                Permission::CustomersUpdate,
                Permission::CustomersExport,
                Permission::PlansView,
                Permission::ModulesView,
                // Lisans sunucusu (W3): lisanslar, aktivasyonlar, sürümler, imza anahtarları
                Permission::LicensesView,
                Permission::ActivationsView,
                Permission::LicenseCheckLogsView,
                Permission::LicenseModuleRequestsView,
                Permission::LicenseModuleRequestsUpdate,
                Permission::ReleasesView,
                // Faturalama (W7): siparişler, abonelikler, ödemeler, faturalar, defter, vergi
                Permission::OrdersView,
                Permission::SubscriptionsView,
                Permission::PaymentsSync,
                Permission::RefundsView,
                Permission::DisputesView,
                Permission::InvoicesView,
                Permission::LedgerView,
                // İzleme (W4): izleyiciler, olaylar, bakım pencereleri
                Permission::IncidentsView,
                Permission::IncidentsManage,
                Permission::MaintenanceWindowsView,
                // Destek (W6-S): biletler, kuyruklar, SLA, posta kutuları, raporlar
                Permission::TicketsCreate,
                Permission::TicketsUpdate,
                Permission::TicketsAssign,
                Permission::TicketsMerge,
                Permission::TicketsDelete,
                Permission::TicketsRestore,
                Permission::TicketsExport,
                Permission::SupportQueuesView,
                Permission::SupportSlaView,
                Permission::SupportCannedManage,
                Permission::SupportRulesView,
                Permission::SupportCsatView,
                Permission::SupportReportsView,
                // İletişim ve geliştirici altyapısı (W7): e-posta, SMS, şablonlar, günlük, API, webhook
                Permission::MessageTemplatesView,
                Permission::MessageTemplatesPreview,
                Permission::MessageLogView,
                Permission::MessageSuppressionsView,
                Permission::NotificationCenterView,
                // Kontrol paneli gerçek veri ve güvenlik uyarıları (W-D)
                Permission::DashboardCustomize,
                Permission::RenewalsView,
                // İçerik yönetimi ve genel site (W5)
                Permission::CmsPagesView,
                Permission::CmsPostsView,
                Permission::CmsFormsView,
                Permission::CmsFormsUpdate,
            ],
            UserRole::Viewer => [
                Permission::DashboardView,
                Permission::TicketsView,
                Permission::MonitoringView,
                Permission::PaymentsView,
                Permission::CustomersView,
                Permission::PlansView,
                Permission::ModulesView,
                // Lisans sunucusu (W3): lisanslar, aktivasyonlar, sürümler, imza anahtarları
                Permission::LicensesView,
                Permission::ActivationsView,
                Permission::LicenseModuleRequestsView,
                Permission::ReleasesView,
                // Faturalama (W7): siparişler, abonelikler, ödemeler, faturalar, defter, vergi
                Permission::OrdersView,
                Permission::SubscriptionsView,
                Permission::RefundsView,
                Permission::DisputesView,
                Permission::InvoicesView,
                Permission::CouponsView,
                // İzleme (W4): izleyiciler, olaylar, bakım pencereleri
                Permission::IncidentsView,
                Permission::MaintenanceWindowsView,
                // Destek (W6-S): biletler, kuyruklar, SLA, posta kutuları, raporlar
                Permission::SupportQueuesView,
                Permission::SupportSlaView,
                Permission::SupportCsatView,
                Permission::SupportReportsView,
                // İletişim ve geliştirici altyapısı (W7): e-posta, SMS, şablonlar, günlük, API, webhook
                Permission::NotificationCenterView,
                // Kontrol paneli gerçek veri ve güvenlik uyarıları (W-D)
                Permission::DashboardCustomize,
                Permission::RenewalsView,
                // İçerik yönetimi ve genel site (W5)
                Permission::CmsPagesView,
                Permission::CmsPostsView,
                Permission::CmsTaxonomyView,
                Permission::CmsCatalogProfilesView,
                Permission::CmsMenusView,
                Permission::CmsFaqView,
                Permission::CmsFeaturesView,
                Permission::CmsMediaView,
            ],
        };
    }

    public static function allows(UserRole $role, Permission $permission): bool
    {
        return in_array($permission, self::for($role), true);
    }
}
