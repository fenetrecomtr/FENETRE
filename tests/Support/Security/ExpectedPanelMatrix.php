<?php

namespace Tests\Support\Security;

use App\Filament\Pages\Api\ApiOverview;
use App\Filament\Pages\Api\ManageApiSettings;
use App\Filament\Pages\Billing\ManageBillingSettings;
use App\Filament\Pages\Cms\HomePageEditor;
use App\Filament\Pages\Cms\ManageSiteSettings;
use App\Filament\Pages\Comms\ManageCommsSettings;
use App\Filament\Pages\Comms\ManageNotificationSettings;
use App\Filament\Pages\Comms\NotificationCenter;
use App\Filament\Pages\Comms\NotificationPreferences;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\DashboardSettings;
use App\Filament\Pages\ManageGeneralSettings;
use App\Filament\Pages\ManageGeoFiles;
use App\Filament\Pages\ManageLicenseServerSettings;
use App\Filament\Pages\ManagePwaSettings;
use App\Filament\Pages\ManageSeoSettings;
use App\Filament\Pages\Monitoring\LiveBoardPage;
use App\Filament\Pages\Monitoring\ManageAlertSubscriptions;
use App\Filament\Pages\Monitoring\ManageMonitoringSettings;
use App\Filament\Pages\Ops\LogViewer;
use App\Filament\Pages\Ops\OperatorGuidePage;
use App\Filament\Pages\Ops\SystemHealth;
use App\Filament\Pages\Support\Reports\SupportReports;
use App\Filament\Pages\TranslationManager;
use App\Filament\Resources\Activities\ActivityResource;
use App\Filament\Resources\Api\ApiTokens\ApiTokenResource;
use App\Filament\Resources\Api\WebhookDeliveries\WebhookDeliveryResource;
use App\Filament\Resources\Api\WebhookEndpoints\WebhookEndpointResource;
use App\Filament\Resources\Billing\Coupons\CouponResource;
use App\Filament\Resources\Billing\Disputes\PaymentDisputeResource;
use App\Filament\Resources\Billing\ExchangeRates\ExchangeRateResource;
use App\Filament\Resources\Billing\Invoices\InvoiceResource;
use App\Filament\Resources\Billing\Ledger\LedgerEntryResource;
use App\Filament\Resources\Billing\Orders\OrderResource;
use App\Filament\Resources\Billing\Payments\PaymentResource;
use App\Filament\Resources\Billing\Refunds\RefundResource;
use App\Filament\Resources\Billing\Subscriptions\SubscriptionResource;
use App\Filament\Resources\Billing\TaxRates\TaxRateResource;
use App\Filament\Resources\Billing\WebhookEvents\PaymentEventResource;
use App\Filament\Resources\Cms\Authors\AuthorResource;
use App\Filament\Resources\Cms\Categories\PostCategoryResource;
use App\Filament\Resources\Cms\Faq\FaqGroupResource;
use App\Filament\Resources\Cms\Features\FeatureGroupResource;
use App\Filament\Resources\Cms\Forms\FormSubmissionResource;
use App\Filament\Resources\Cms\Media\MediaResource;
use App\Filament\Resources\Cms\Menus\MenuResource;
use App\Filament\Resources\Cms\NotFound\NotFoundHitResource;
use App\Filament\Resources\Cms\Pages\PageResource;
use App\Filament\Resources\Cms\Posts\PostResource;
use App\Filament\Resources\Cms\Profiles\CatalogProfileResource;
use App\Filament\Resources\Cms\Redirects\RedirectResource;
use App\Filament\Resources\Cms\Screenshots\ScreenshotResource;
use App\Filament\Resources\Cms\Services\ServiceResource;
use App\Filament\Resources\Cms\Tags\TagResource;
use App\Filament\Resources\Comms\Messages\OutboundMessageResource;
use App\Filament\Resources\Comms\Rules\NotificationRuleResource;
use App\Filament\Resources\Comms\Suppressions\SuppressionResource;
use App\Filament\Resources\Comms\Templates\CommsTemplateResource;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Licensing\LicenseActivations\LicenseActivationResource;
use App\Filament\Resources\Licensing\LicenseCheckLogs\LicenseCheckLogResource;
use App\Filament\Resources\Licensing\LicenseModuleRequests\LicenseModuleRequestResource;
use App\Filament\Resources\Licensing\LicenseReleases\LicenseReleaseResource;
use App\Filament\Resources\Licensing\Licenses\LicenseResource;
use App\Filament\Resources\Licensing\LicenseSigningKeys\LicenseSigningKeyResource;
use App\Filament\Resources\Modules\ModuleResource;
use App\Filament\Resources\Monitoring\Components\ComponentResource;
use App\Filament\Resources\Monitoring\Incidents\IncidentResource;
use App\Filament\Resources\Monitoring\MaintenanceWindows\MaintenanceWindowResource;
use App\Filament\Resources\Monitoring\Monitors\MonitorResource;
use App\Filament\Resources\Ops\BackupRuns\BackupRunResource;
use App\Filament\Resources\Ops\Deployments\DeploymentResource;
use App\Filament\Resources\Plans\PlanResource;
use App\Filament\Resources\Support\AssignmentRules\AssignmentRuleResource;
use App\Filament\Resources\Support\BlockedSenders\BlockedSenderResource;
use App\Filament\Resources\Support\CannedResponses\CannedResponseResource;
use App\Filament\Resources\Support\Categories\SupportCategoryResource;
use App\Filament\Resources\Support\CsatResponses\CsatResponseResource;
use App\Filament\Resources\Support\Holidays\SupportHolidayResource;
use App\Filament\Resources\Support\Mailboxes\SupportMailboxResource;
use App\Filament\Resources\Support\Queues\SupportQueueResource;
use App\Filament\Resources\Support\SlaPolicies\SupportSlaPolicyResource;
use App\Filament\Resources\Support\Tags\SupportTagResource;
use App\Filament\Resources\Support\Tickets\TicketResource;
use App\Filament\Resources\Users\UserResource;

/**
 * Panel yetki matrisinin ELLE yazılmış beklenen hali (kod değişirse test bilinçli güncellenir).
 *
 * Kaynaklar için her hücre yedi karakterdir, sırayla: viewAny, create, edit, delete, view, forceDelete, restore
 * (1 = izinli, 0 = yasak, E = ayrıntısı kayda bağlı ve boş kayıtla çözülemeyen yetenek). Sayfalar için tek karakterdir (erişim).
 * Sütun sırası: owner, admin, editor, support, viewer. Kaynak: `App\Auth\RolePermissions` + ilgili politikalar.
 */
final class ExpectedPanelMatrix
{
    public const ROLES = ['owner', 'admin', 'editor', 'support', 'viewer'];

    /** @return array<class-string, array<string, string>> */
    public static function resources(): array
    {
        return [
            ActivityResource::class => ['owner' => '1000100', 'admin' => '1000100', 'editor' => '0000000', 'support' => '0000000', 'viewer' => '0000000'],
            ApiTokenResource::class => ['owner' => '1100100', 'admin' => '1100000', 'editor' => '0000000', 'support' => '0000000', 'viewer' => '0000000'],
            WebhookDeliveryResource::class => ['owner' => '1000100', 'admin' => '1000100', 'editor' => '0000000', 'support' => '0000000', 'viewer' => '0000000'],
            WebhookEndpointResource::class => ['owner' => '1111100', 'admin' => '1111100', 'editor' => '0000000', 'support' => '0000000', 'viewer' => '0000000'],
            CouponResource::class => ['owner' => '1111100', 'admin' => '1111100', 'editor' => '0000000', 'support' => '0000000', 'viewer' => '1000100'],
            PaymentDisputeResource::class => ['owner' => '1000100', 'admin' => '1000100', 'editor' => '0000000', 'support' => '1000100', 'viewer' => '1000100'],
            ExchangeRateResource::class => ['owner' => '1000100', 'admin' => '1000100', 'editor' => '0000000', 'support' => '0000000', 'viewer' => '0000000'],
            InvoiceResource::class => ['owner' => '1000100', 'admin' => '1000100', 'editor' => '0000000', 'support' => '1000100', 'viewer' => '1000100'],
            LedgerEntryResource::class => ['owner' => '1000100', 'admin' => '1000100', 'editor' => '0000000', 'support' => '1000100', 'viewer' => '0000000'],
            OrderResource::class => ['owner' => '1000100', 'admin' => '1000100', 'editor' => '0000000', 'support' => '1000100', 'viewer' => '1000100'],
            PaymentResource::class => ['owner' => '1000100', 'admin' => '1000100', 'editor' => '0000000', 'support' => '1000100', 'viewer' => '1000100'],
            RefundResource::class => ['owner' => '1000100', 'admin' => '1000100', 'editor' => '0000000', 'support' => '1000100', 'viewer' => '1000100'],
            SubscriptionResource::class => ['owner' => '1000100', 'admin' => '1000100', 'editor' => '0000000', 'support' => '1000100', 'viewer' => '1000100'],
            TaxRateResource::class => ['owner' => '1110100', 'admin' => '1000100', 'editor' => '0000000', 'support' => '0000000', 'viewer' => '0000000'],
            PaymentEventResource::class => ['owner' => '1000100', 'admin' => '1000100', 'editor' => '0000000', 'support' => '0000000', 'viewer' => '0000000'],
            AuthorResource::class => ['owner' => '1111101', 'admin' => '1111101', 'editor' => '1111101', 'support' => '0000000', 'viewer' => '1000100'],
            PostCategoryResource::class => ['owner' => '1111101', 'admin' => '1111101', 'editor' => '1111101', 'support' => '0000000', 'viewer' => '1000100'],
            FaqGroupResource::class => ['owner' => '1111101', 'admin' => '1111101', 'editor' => '1111101', 'support' => '0000000', 'viewer' => '1000100'],
            FormSubmissionResource::class => ['owner' => '1111100', 'admin' => '1011100', 'editor' => '0000000', 'support' => '1010100', 'viewer' => '0000000'],
            MediaResource::class => ['owner' => '1111101', 'admin' => '1111101', 'editor' => '1111101', 'support' => '0000000', 'viewer' => '1000100'],
            NotFoundHitResource::class => ['owner' => '1011101', 'admin' => '1011101', 'editor' => '1000100', 'support' => '0000000', 'viewer' => '0000000'],
            PageResource::class => ['owner' => '1111100', 'admin' => '1111100', 'editor' => '1110100', 'support' => '1000100', 'viewer' => '1000100'],
            // Hizmetler sayfa modeliyle aynı yetkiyi kullanır (ayrı ekran, aynı politika).
            ServiceResource::class => ['owner' => '1111100', 'admin' => '1111100', 'editor' => '1110100', 'support' => '1000100', 'viewer' => '1000100'],
            PostResource::class => ['owner' => '1111100', 'admin' => '1111100', 'editor' => '1110100', 'support' => '1000100', 'viewer' => '1000100'],
            RedirectResource::class => ['owner' => '1111101', 'admin' => '1111101', 'editor' => '1000100', 'support' => '0000000', 'viewer' => '0000000'],
            ScreenshotResource::class => ['owner' => '1111101', 'admin' => '1111101', 'editor' => '1111101', 'support' => '0000000', 'viewer' => '1000100'],
            TagResource::class => ['owner' => '1111101', 'admin' => '1111101', 'editor' => '1111101', 'support' => '0000000', 'viewer' => '1000100'],
            OutboundMessageResource::class => ['owner' => '1000100', 'admin' => '1000100', 'editor' => '0000000', 'support' => '1000100', 'viewer' => '0000000'],
            NotificationRuleResource::class => ['owner' => '1010100', 'admin' => '1010100', 'editor' => '0000000', 'support' => '0000000', 'viewer' => '0000000'],
            SuppressionResource::class => ['owner' => '1100100', 'admin' => '1100100', 'editor' => '0000000', 'support' => '1000100', 'viewer' => '0000000'],
            CommsTemplateResource::class => ['owner' => '1010100', 'admin' => '1010100', 'editor' => '10E0100', 'support' => '1000100', 'viewer' => '0000000'],
            CustomerResource::class => ['owner' => '1111100', 'admin' => '1111100', 'editor' => '1000100', 'support' => '1110100', 'viewer' => '1000100'],
            LicenseActivationResource::class => ['owner' => '1110100', 'admin' => '1000100', 'editor' => '0000000', 'support' => '1000100', 'viewer' => '1000100'],
            LicenseCheckLogResource::class => ['owner' => '1110100', 'admin' => '1000100', 'editor' => '0000000', 'support' => '1000100', 'viewer' => '0000000'],
            LicenseModuleRequestResource::class => ['owner' => '1110100', 'admin' => '1010100', 'editor' => '0000000', 'support' => '1010100', 'viewer' => '1000100'],
            LicenseReleaseResource::class => ['owner' => '1100100', 'admin' => '1100100', 'editor' => '0000000', 'support' => '1000100', 'viewer' => '1000100'],
            LicenseSigningKeyResource::class => ['owner' => '1110100', 'admin' => '0000000', 'editor' => '0000000', 'support' => '0000000', 'viewer' => '0000000'],
            LicenseResource::class => ['owner' => '1110100', 'admin' => '1110100', 'editor' => '0000000', 'support' => '1000100', 'viewer' => '1000100'],
            ModuleResource::class => ['owner' => '1111100', 'admin' => '1111100', 'editor' => '1000100', 'support' => '1000100', 'viewer' => '1000100'],
            ComponentResource::class => ['owner' => '1111101', 'admin' => '1111101', 'editor' => '0000000', 'support' => '0000000', 'viewer' => '0000000'],
            IncidentResource::class => ['owner' => '1110100', 'admin' => '1110100', 'editor' => '0000000', 'support' => '1110100', 'viewer' => '1000100'],
            MaintenanceWindowResource::class => ['owner' => '1111101', 'admin' => '1111101', 'editor' => '0000000', 'support' => '1000100', 'viewer' => '1000100'],
            MonitorResource::class => ['owner' => '1111101', 'admin' => '1111101', 'editor' => '0000000', 'support' => '1000100', 'viewer' => '1000100'],
            BackupRunResource::class => ['owner' => '1000100', 'admin' => '1000100', 'editor' => '0000000', 'support' => '0000000', 'viewer' => '0000000'],
            PlanResource::class => ['owner' => '1111100', 'admin' => '1111100', 'editor' => '1000100', 'support' => '1000100', 'viewer' => '1000100'],
            AssignmentRuleResource::class => ['owner' => '1111101', 'admin' => '1111101', 'editor' => '0000000', 'support' => '1000100', 'viewer' => '0000000'],
            BlockedSenderResource::class => ['owner' => '1111100', 'admin' => '1111100', 'editor' => '0000000', 'support' => '0000000', 'viewer' => '0000000'],
            CannedResponseResource::class => ['owner' => '111E10E', 'admin' => '11EEE0E', 'editor' => '00EEE0E', 'support' => '11EEE0E', 'viewer' => '00EEE0E'],
            SupportCategoryResource::class => ['owner' => '1111101', 'admin' => '1111101', 'editor' => '0000000', 'support' => '1000100', 'viewer' => '1000100'],
            CsatResponseResource::class => ['owner' => '1000100', 'admin' => '1000100', 'editor' => '0000000', 'support' => '1000100', 'viewer' => '1000100'],
            SupportHolidayResource::class => ['owner' => '1111100', 'admin' => '1111100', 'editor' => '0000000', 'support' => '1000100', 'viewer' => '1000100'],
            SupportMailboxResource::class => ['owner' => '1111101', 'admin' => '1111101', 'editor' => '0000000', 'support' => '0000000', 'viewer' => '0000000'],
            SupportQueueResource::class => ['owner' => '1111101', 'admin' => '1111101', 'editor' => '0000000', 'support' => '1000100', 'viewer' => '1000100'],
            SupportSlaPolicyResource::class => ['owner' => '1111101', 'admin' => '1111101', 'editor' => '0000000', 'support' => '1000100', 'viewer' => '1000100'],
            SupportTagResource::class => ['owner' => '1111100', 'admin' => '1111100', 'editor' => '0000000', 'support' => '1000100', 'viewer' => '1000100'],
            TicketResource::class => ['owner' => '111E100', 'admin' => '111E100', 'editor' => '000E000', 'support' => '111E100', 'viewer' => '100E100'],
            FeatureGroupResource::class => ['owner' => '1111101', 'admin' => '1111101', 'editor' => '1111101', 'support' => '0000000', 'viewer' => '1000100'],
            MenuResource::class => ['owner' => '1110101', 'admin' => '1010101', 'editor' => '1000100', 'support' => '0000000', 'viewer' => '1000100'],
            CatalogProfileResource::class => ['owner' => '1110100', 'admin' => '1110100', 'editor' => '1110100', 'support' => '0000000', 'viewer' => '1000100'],
            DeploymentResource::class => ['owner' => '1000100', 'admin' => '1000100', 'editor' => '0000000', 'support' => '0000000', 'viewer' => '0000000'],
            UserResource::class => ['owner' => '1111101', 'admin' => '1111101', 'editor' => '0000000', 'support' => '0000000', 'viewer' => '0000000'],
        ];
    }

    /** @return array<class-string, array<string, string>> */
    public static function pages(): array
    {
        return [
            ApiOverview::class => ['owner' => '1', 'admin' => '1', 'editor' => '0', 'support' => '0', 'viewer' => '0'],
            ManageBillingSettings::class => ['owner' => '1', 'admin' => '1', 'editor' => '0', 'support' => '0', 'viewer' => '0'],
            HomePageEditor::class => ['owner' => '1', 'admin' => '1', 'editor' => '1', 'support' => '0', 'viewer' => '0'],
            ManageSiteSettings::class => ['owner' => '1', 'admin' => '1', 'editor' => '1', 'support' => '0', 'viewer' => '0'],
            ManageCommsSettings::class => ['owner' => '1', 'admin' => '1', 'editor' => '0', 'support' => '0', 'viewer' => '0'],
            NotificationCenter::class => ['owner' => '1', 'admin' => '1', 'editor' => '1', 'support' => '1', 'viewer' => '1'],
            NotificationPreferences::class => ['owner' => '1', 'admin' => '1', 'editor' => '1', 'support' => '1', 'viewer' => '1'],
            Dashboard::class => ['owner' => '1', 'admin' => '1', 'editor' => '1', 'support' => '1', 'viewer' => '1'],
            DashboardSettings::class => ['owner' => '1', 'admin' => '1', 'editor' => '1', 'support' => '1', 'viewer' => '1'],
            ManageGeneralSettings::class => ['owner' => '1', 'admin' => '1', 'editor' => '0', 'support' => '0', 'viewer' => '0'],
            ManageGeoFiles::class => ['owner' => '1', 'admin' => '1', 'editor' => '1', 'support' => '0', 'viewer' => '0'],
            ManagePwaSettings::class => ['owner' => '1', 'admin' => '1', 'editor' => '0', 'support' => '0', 'viewer' => '0'],
            ManageSeoSettings::class => ['owner' => '1', 'admin' => '1', 'editor' => '1', 'support' => '0', 'viewer' => '0'],
            LiveBoardPage::class => ['owner' => '1', 'admin' => '1', 'editor' => '0', 'support' => '1', 'viewer' => '1'],
            ManageAlertSubscriptions::class => ['owner' => '1', 'admin' => '1', 'editor' => '0', 'support' => '1', 'viewer' => '1'],
            ManageMonitoringSettings::class => ['owner' => '1', 'admin' => '1', 'editor' => '0', 'support' => '0', 'viewer' => '0'],
            OperatorGuidePage::class => ['owner' => '1', 'admin' => '1', 'editor' => '0', 'support' => '0', 'viewer' => '0'],
            SystemHealth::class => ['owner' => '1', 'admin' => '1', 'editor' => '0', 'support' => '0', 'viewer' => '0'],
            SupportReports::class => ['owner' => '1', 'admin' => '1', 'editor' => '0', 'support' => '1', 'viewer' => '1'],
            ManageApiSettings::class => ['owner' => '1', 'admin' => '0', 'editor' => '0', 'support' => '0', 'viewer' => '0'],
            ManageNotificationSettings::class => ['owner' => '1', 'admin' => '1', 'editor' => '0', 'support' => '0', 'viewer' => '0'],
            ManageLicenseServerSettings::class => ['owner' => '1', 'admin' => '1', 'editor' => '0', 'support' => '1', 'viewer' => '1'],
            LogViewer::class => ['owner' => '1', 'admin' => '1', 'editor' => '0', 'support' => '0', 'viewer' => '0'],
            TranslationManager::class => ['owner' => '1', 'admin' => '1', 'editor' => '1', 'support' => '0', 'viewer' => '0'],
        ];
    }
}
