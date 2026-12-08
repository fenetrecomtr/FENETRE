<?php

namespace App\Auth;

/**
 * Panelin tüm izinleri; tek kaynak. Değer biçimi `kaynak.eylem` (küçük harf, snake_case);
 * aynı değer Gate yetenek adıdır (`Gate::allows('customers.view')`).
 *
 * İzinlerin hangi rolde olduğu `RolePermissions` içindedir.
 */
enum Permission: string
{
    // Kontrol Paneli ve kontrol paneli bileşenleri
    case DashboardView = 'dashboard.view';
    case TicketsView = 'tickets.view';
    case MonitoringView = 'monitoring.view';
    case PaymentsView = 'payments.view';
    case ActivityLogView = 'activity_log.view';
    case ActivityLogExport = 'activity_log.export';

    // Müşteriler (iletişim kişileri ve kurulumlar da bu izinlerle yönetilir)
    case CustomersView = 'customers.view';
    case CustomersCreate = 'customers.create';
    case CustomersUpdate = 'customers.update';
    case CustomersDelete = 'customers.delete';
    case CustomersRestore = 'customers.restore';
    case CustomersForceDelete = 'customers.force_delete';
    case CustomersExport = 'customers.export';
    case CustomersImport = 'customers.import';

    // Planlar (fiyat satırları `plans.update` ile yönetilir)
    case PlansView = 'plans.view';
    case PlansCreate = 'plans.create';
    case PlansUpdate = 'plans.update';
    case PlansDelete = 'plans.delete';
    case PlansRestore = 'plans.restore';
    case PlansForceDelete = 'plans.force_delete';

    // Modüller (fiyat satırları `modules.update` ile yönetilir)
    case ModulesView = 'modules.view';
    case ModulesCreate = 'modules.create';
    case ModulesUpdate = 'modules.update';
    case ModulesDelete = 'modules.delete';
    case ModulesRestore = 'modules.restore';
    case ModulesForceDelete = 'modules.force_delete';

    // Ayar sayfaları
    case SettingsGeneralView = 'settings_general.view';
    case SettingsGeneralManage = 'settings_general.manage';
    case SettingsPanelPathManage = 'settings_general.manage_panel_path';
    case SettingsSeoView = 'settings_seo.view';
    case SettingsSeoManage = 'settings_seo.manage';
    case SettingsSeoManageCritical = 'settings_seo.manage_critical';
    case GeoFilesView = 'geo_files.view';
    case GeoFilesManage = 'geo_files.manage';
    case GeoFilesManageCritical = 'geo_files.manage_critical';
    case SettingsPwaView = 'settings_pwa.view';
    case SettingsPwaManage = 'settings_pwa.manage';
    case SettingsPwaManageCritical = 'settings_pwa.manage_critical';
    case TranslationsView = 'translations.view';
    case TranslationsManage = 'translations.manage';
    case TranslationsManageCritical = 'translations.manage_critical';

    // Kullanıcılar (rol atama, parola/MFA sıfırlama, oturum kapatma ve etkinlik durumu ayrı, kritik izinlerdir)
    case UsersView = 'users.view';
    case UsersCreate = 'users.create';
    case UsersUpdate = 'users.update';
    case UsersDelete = 'users.delete';
    case UsersAssignRoles = 'users.assign_roles';
    case UsersResetPassword = 'users.reset_password';
    case UsersResetMfa = 'users.reset_mfa';
    case UsersRevokeSessions = 'users.revoke_sessions';
    case UsersToggleActive = 'users.toggle_active';

    // Lisans sunucusu (W3): lisanslar, aktivasyonlar, sürümler, imza anahtarları
    case LicensesView = 'licenses.view';
    case LicensesCreate = 'licenses.create';
    case LicensesUpdate = 'licenses.update';
    case LicensesDelete = 'licenses.delete';
    case LicensesRestore = 'licenses.restore';
    case LicensesRevealKey = 'licenses.reveal_key';
    case LicensesRotateKey = 'licenses.rotate_key';
    case LicensesRevoke = 'licenses.revoke';
    case LicensesResetActivation = 'licenses.reset_activation';
    case ActivationsView = 'activations.view';
    case ActivationsReset = 'activations.reset';
    case LicenseCheckLogsView = 'license_check_logs.view';
    case LicenseModuleRequestsView = 'license_module_requests.view';
    case LicenseModuleRequestsUpdate = 'license_module_requests.update';
    case ReleasesView = 'releases.view';
    case ReleasesCreate = 'releases.create';
    case ReleasesUpdate = 'releases.update';
    case ReleasesDelete = 'releases.delete';
    case ReleasesPublish = 'releases.publish';
    case ReleasesWithdraw = 'releases.withdraw';
    case SigningKeysView = 'signing_keys.view';
    case SigningKeysManage = 'signing_keys.manage';

    // Faturalama (W7): siparişler, abonelikler, ödemeler, faturalar, defter, vergi
    case OrdersView = 'orders.view';
    case OrdersCreate = 'orders.create';
    case OrdersUpdate = 'orders.update';
    case OrdersCancel = 'orders.cancel';
    case SubscriptionsView = 'subscriptions.view';
    case SubscriptionsUpdate = 'subscriptions.update';
    case SubscriptionsCancel = 'subscriptions.cancel';
    case SubscriptionsAdjust = 'subscriptions.adjust';
    case PaymentsCreate = 'payments.create';
    case PaymentsUpdate = 'payments.update';
    case PaymentsExport = 'payments.export';
    case PaymentsRecordManual = 'payments.record_manual';
    case PaymentsSync = 'payments.sync';
    case PaymentsRefund = 'payments.refund';
    case RefundsView = 'refunds.view';
    case DisputesView = 'disputes.view';
    case DisputesUpdate = 'disputes.update';
    case InvoicesView = 'invoices.view';
    case InvoicesCreate = 'invoices.create';
    case InvoicesUpdate = 'invoices.update';
    case InvoicesExport = 'invoices.export';
    case InvoicesVoid = 'invoices.void';
    case InvoicesCreditNote = 'invoices.credit_note';
    case InvoicesLinkLegalDocument = 'invoices.link_legal_document';
    case CouponsView = 'coupons.view';
    case CouponsCreate = 'coupons.create';
    case CouponsUpdate = 'coupons.update';
    case CouponsDelete = 'coupons.delete';
    case BillingEventsView = 'billing_events.view';
    case BillingEventsReprocess = 'billing_events.reprocess';
    case LedgerView = 'ledger.view';
    case LedgerExport = 'ledger.export';
    case LedgerAdjust = 'ledger.adjust';
    case TaxRatesView = 'tax_rates.view';
    case TaxRatesManage = 'tax_rates.manage';
    case SettingsBillingView = 'settings_billing.view';
    case SettingsBillingManage = 'settings_billing.manage';

    // İzleme (W4): izleyiciler, olaylar, bakım pencereleri
    case MonitoringManage = 'monitoring.manage';
    case MonitoringDelete = 'monitoring.delete';
    case MonitoringExport = 'monitoring.export';
    case MonitoringHeartbeatToken = 'monitoring.heartbeat_token';
    case MonitoringSettingsView = 'monitoring_settings.view';
    case MonitoringSettingsManage = 'monitoring_settings.manage';
    case IncidentsView = 'incidents.view';
    case IncidentsManage = 'incidents.manage';
    case IncidentsPublish = 'incidents.publish';
    case MaintenanceWindowsView = 'maintenance_windows.view';
    case MaintenanceWindowsManage = 'maintenance_windows.manage';

    // Destek (W6-S): biletler, kuyruklar, SLA, posta kutuları, raporlar
    case TicketsCreate = 'tickets.create';
    case TicketsUpdate = 'tickets.update';
    case TicketsAssign = 'tickets.assign';
    case TicketsMerge = 'tickets.merge';
    case TicketsDelete = 'tickets.delete';
    case TicketsRestore = 'tickets.restore';
    case TicketsExport = 'tickets.export';
    case TicketsAnonymize = 'tickets.anonymize';
    case SupportQueuesView = 'support_queues.view';
    case SupportQueuesManage = 'support_queues.manage';
    case SupportSlaView = 'support_sla.view';
    case SupportSlaManage = 'support_sla.manage';
    case SupportCannedManage = 'support_canned.manage';
    case SupportRulesView = 'support_rules.view';
    case SupportRulesManage = 'support_rules.manage';
    case SupportMailboxesView = 'support_mailboxes.view';
    case SupportMailboxesManage = 'support_mailboxes.manage';
    case SupportBlocklistManage = 'support_blocklist.manage';
    case SupportCsatView = 'support_csat.view';
    case SupportReportsView = 'support_reports.view';
    case SupportReportsExport = 'support_reports.export';

    // İletişim ve geliştirici altyapısı (W7): e-posta, SMS, şablonlar, günlük, API, webhook
    case SettingsMailView = 'settings_mail.view';
    case SettingsMailManage = 'settings_mail.manage';
    case SettingsMailManageSecrets = 'settings_mail.manage_secrets';
    case SettingsSmsView = 'settings_sms.view';
    case SettingsSmsManage = 'settings_sms.manage';
    case SettingsSmsManageSecrets = 'settings_sms.manage_secrets';
    case MessageTemplatesView = 'message_templates.view';
    case MessageTemplatesUpdate = 'message_templates.update';
    case MessageTemplatesPreview = 'message_templates.preview';
    case MessageTemplatesSendTest = 'message_templates.send_test';
    case MessageTemplatesReset = 'message_templates.reset';
    case MessageLogView = 'message_log.view';
    case MessageLogExport = 'message_log.export';
    case MessageLogResend = 'message_log.resend';
    case MessageLogRevealRecipient = 'message_log.reveal_recipient';
    case MessageSuppressionsView = 'message_suppressions.view';
    case MessageSuppressionsManage = 'message_suppressions.manage';
    case NotificationRulesView = 'notification_rules.view';
    case NotificationRulesManage = 'notification_rules.manage';
    case NotificationCenterView = 'notification_center.view';
    case ApiTokensView = 'api_tokens.view';
    case ApiTokensCreate = 'api_tokens.create';
    case ApiTokensRevoke = 'api_tokens.revoke';
    case ApiTokensViewAll = 'api_tokens.view_all';
    case ApiTokensCreateForOthers = 'api_tokens.create_for_others';
    case ApiTokensRevokeAll = 'api_tokens.revoke_all';
    case WebhooksView = 'webhooks.view';
    case WebhooksCreate = 'webhooks.create';
    case WebhooksUpdate = 'webhooks.update';
    case WebhooksDelete = 'webhooks.delete';
    case WebhooksRotateSecret = 'webhooks.rotate_secret';
    case WebhooksReplay = 'webhooks.replay';
    case WebhookDeliveriesView = 'webhook_deliveries.view';
    case ApiLogsView = 'api_logs.view';

    // Kontrol paneli gerçek veri ve güvenlik uyarıları (W-D)
    case DashboardCustomize = 'dashboard.customize';
    case SecurityAlertsView = 'security_alerts.view';
    case SecurityAlertsDismiss = 'security_alerts.dismiss';
    case RenewalsView = 'renewals.view';

    // İçerik yönetimi ve genel site (W5)
    case CmsPagesView = 'cms_pages.view';
    case CmsPagesCreate = 'cms_pages.create';
    case CmsPagesUpdate = 'cms_pages.update';
    case CmsPagesDelete = 'cms_pages.delete';
    case CmsPagesRestore = 'cms_pages.restore';
    case CmsPagesPublish = 'cms_pages.publish';
    case CmsPostsView = 'cms_posts.view';
    case CmsPostsCreate = 'cms_posts.create';
    case CmsPostsUpdate = 'cms_posts.update';
    case CmsPostsDelete = 'cms_posts.delete';
    case CmsPostsRestore = 'cms_posts.restore';
    case CmsPostsPublish = 'cms_posts.publish';
    case CmsTaxonomyView = 'cms_taxonomy.view';
    case CmsTaxonomyManage = 'cms_taxonomy.manage';
    case CmsCatalogProfilesView = 'cms_catalog_profiles.view';
    case CmsCatalogProfilesUpdate = 'cms_catalog_profiles.update';
    case CmsCatalogProfilesPublish = 'cms_catalog_profiles.publish';
    case CmsMenusView = 'cms_menus.view';
    case CmsMenusManage = 'cms_menus.manage';
    case CmsFaqView = 'cms_faq.view';
    case CmsFaqManage = 'cms_faq.manage';
    case CmsFeaturesView = 'cms_features.view';
    case CmsFeaturesManage = 'cms_features.manage';
    case CmsMediaView = 'cms_media.view';
    case CmsMediaManage = 'cms_media.manage';
    case CmsRedirectsView = 'cms_redirects.view';
    case CmsRedirectsManage = 'cms_redirects.manage';
    case CmsFormsView = 'cms_forms.view';
    case CmsFormsUpdate = 'cms_forms.update';
    case CmsFormsDelete = 'cms_forms.delete';
    case CmsFormsExport = 'cms_forms.export';
    case CmsRevisionsRestore = 'cms_revisions.restore';
    case SettingsSiteView = 'settings_site.view';
    case SettingsSiteManage = 'settings_site.manage';
    case SettingsSiteManageCritical = 'settings_site.manage_critical';

    // Operasyon (W-OPS): sistem sağlığı, yedekler, sürüm geçmişi, günlükler
    case SystemHealthView = 'system_health.view';
    case SystemHealthRun = 'system_health.run';
    case BackupsView = 'backups.view';
    case BackupsRun = 'backups.run';
    case BackupsVerify = 'backups.verify';

    /** İznin ait olduğu kaynak (`customers.view` için `customers`). */
    public function group(): string
    {
        return explode('.', $this->value, 2)[0];
    }

    /** İznin eylemi (`customers.view` için `view`). */
    public function action(): string
    {
        return explode('.', $this->value, 2)[1];
    }

    /**
     * Kritik izinler SEO sabotajı, siteyi kapatma, kimlik/yetki değişikliği veya veri dışa aktarma gibi
     * yüksek etkili eylemleri korur. Yalnızca açıkça verilen rollerde bulunur ve eylem sırasında
     * parolanın yeniden doğrulanmasını (sudo modu) gerektirir.
     */
    public function isCritical(): bool
    {
        return str_ends_with($this->value, '.manage_critical') || in_array($this, [
            self::UsersDelete,
            self::UsersAssignRoles,
            self::UsersResetPassword,
            self::UsersResetMfa,
            self::UsersRevokeSessions,
            self::UsersToggleActive,
            self::ActivityLogExport,
            self::LicensesRevealKey,
            self::LicensesRotateKey,
            self::LicensesRevoke,
            self::LicensesResetActivation,
            self::ActivationsReset,
            self::ReleasesPublish,
            self::ReleasesWithdraw,
            self::SigningKeysManage,
            self::OrdersCancel,
            self::SubscriptionsCancel,
            self::SubscriptionsAdjust,
            self::PaymentsRecordManual,
            self::PaymentsRefund,
            self::InvoicesVoid,
            self::InvoicesCreditNote,
            self::BillingEventsReprocess,
            self::LedgerAdjust,
            self::TaxRatesManage,
            self::MonitoringDelete,
            self::MonitoringHeartbeatToken,
            self::MonitoringSettingsManage,
            self::IncidentsPublish,
            self::TicketsAnonymize,
            self::SupportMailboxesManage,
            self::SettingsMailManageSecrets,
            self::SettingsSmsManageSecrets,
            self::MessageTemplatesSendTest,
            self::MessageTemplatesReset,
            self::MessageLogResend,
            self::MessageLogRevealRecipient,
            self::MessageSuppressionsManage,
            self::ApiTokensCreate,
            self::ApiTokensRevoke,
            self::ApiTokensCreateForOthers,
            self::ApiTokensRevokeAll,
            self::WebhooksRotateSecret,
            self::WebhooksReplay,
            self::CmsRedirectsManage,
            self::CmsFormsDelete,
            self::CmsFormsExport,
            self::SettingsSiteManageCritical,
            self::BackupsRun,
            self::SettingsPanelPathManage,
        ], true);
    }
}
