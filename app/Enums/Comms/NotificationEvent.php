<?php

namespace App\Enums\Comms;

use App\Auth\Permission;
use App\Enums\UserRole;

/**
 * Bildirim olay kataloğu: "hangi olay kime, hangi kanaldan, hangi ciddiyetle gider" sorusunun TEK cevabı.
 *
 * Değer = olay anahtarı (`alan.eylem`). Şablon anahtarı = olay anahtarı + kanal. Yeni olay eklemek için
 * buraya durum, `lang/{dil}/notification_events.php` içine varsayılan metinler eklenir; katalogda olmayan olay
 * dağıtıcı tarafından reddedilir. Katalog tutarlılığı `NotificationEventCatalogTest` ile denetlenir.
 */
enum NotificationEvent: string
{
    // --- Hesap ve güvenlik ---
    case UserInvited = 'user.invited';
    case UserPasswordResetByAdmin = 'user.password_reset_by_admin';
    case UserMfaReset = 'user.mfa_reset';
    case UserLoginNewDevice = 'user.login_new_device';
    case UserLoginAlert = 'user.login_alert';
    case UserLocked = 'user.locked';
    case UserAccountLocked = 'user.account_locked';
    case UserEmailChanged = 'user.email_changed';
    case SecuritySentinelTamper = 'security.sentinel_tamper';

    // --- Lisans sunucusu ---
    case LicenseIssued = 'license.issued';
    case LicenseActivated = 'license.activated';
    case LicenseExpiring = 'license.expiring';
    case LicenseExpired = 'license.expired';
    case LicenseSuspended = 'license.suspended';
    case LicenseRevoked = 'license.revoked';
    case LicenseDomainConflict = 'license.domain_conflict';
    case LicenseActivationLimitReached = 'license.activation_limit_reached';
    case LicenseModuleRequested = 'license.module_requested';
    case LicenseModuleGranted = 'license.module_granted';
    case LicenseCheckFailureSpike = 'license.check_failure_spike';
    case ReleasePublished = 'release.published';
    case ReleaseWithdrawn = 'release.withdrawn';
    case SigningKeyCheckFailed = 'signing_key.check_failed';
    case SigningKeyRotationDue = 'signing_key.rotation_due';

    // --- Ödeme, abonelik ve fatura ---
    case PaymentSucceeded = 'payment.succeeded';
    case PaymentFailed = 'payment.failed';
    case PaymentRefunded = 'payment.refunded';
    case PaymentWebhookInvalid = 'payment.webhook_invalid';
    case PaymentMismatch = 'payment.mismatch';
    case PaymentLedgerDrift = 'payment.ledger_drift';
    case SubscriptionRenewalUpcoming = 'subscription.renewal_upcoming';
    case SubscriptionTrialEnding = 'subscription.trial_ending';
    case SubscriptionRenewalFailed = 'subscription.renewal_failed';
    case SubscriptionRenewed = 'subscription.renewed';
    case SubscriptionCancelled = 'subscription.cancelled';
    case BillingInvoiceIssued = 'billing.invoice_issued';
    case BillingInvoiceOverdue = 'billing.invoice_overdue';

    // --- Destek ---
    case SupportTicketReceived = 'support.ticket_received';
    case SupportTicketLookup = 'support.ticket_lookup';
    case SupportTicketCreated = 'support.ticket_created';
    case SupportTicketAssigned = 'support.ticket_assigned';
    case SupportTicketRepliedStaff = 'support.ticket_replied_staff';
    case SupportTicketRepliedCustomer = 'support.ticket_replied_customer';
    case SupportTicketSlaWarning = 'support.ticket_sla_warning';
    case SupportTicketSlaBreached = 'support.ticket_sla_breached';
    case SupportTicketResolved = 'support.ticket_resolved';
    case SupportCsatRequest = 'support.csat_request';

    // --- İzleme ---
    case MonitoringInstallationDown = 'monitoring.installation_down';
    case MonitoringInstallationDegraded = 'monitoring.installation_degraded';
    case MonitoringInstallationStale = 'monitoring.installation_stale';
    case MonitoringInstallationFlapping = 'monitoring.installation_flapping';
    case MonitoringInstallationRecovered = 'monitoring.installation_recovered';
    case MonitoringIncidentOpened = 'monitoring.incident_opened';
    case MonitoringIncidentResolved = 'monitoring.incident_resolved';

    // --- SEO, PWA ve sistem ---
    case SeoSecurityTxtExpiring = 'seo.security_txt_expiring';
    case SeoAuditRegression = 'seo.audit_regression';
    case PwaHealthDegraded = 'pwa.health_degraded';
    case SystemQueueFailuresHigh = 'system.queue_failures_high';
    case SystemMailFailoverActivated = 'system.mail_failover_activated';
    case SystemMailBounceRateHigh = 'system.mail_bounce_rate_high';
    case SystemSmsBalanceLow = 'system.sms_balance_low';
    case SystemSmsFailureSpike = 'system.sms_failure_spike';
    case SystemSchedulerStalled = 'system.scheduler_stalled';
    case SystemBackupFailed = 'system.backup_failed';
    case SystemHealthCheckFailed = 'system.health_check_failed';
    case SystemDiskSpaceLow = 'system.disk_space_low';
    case SystemDigestDaily = 'system.digest_daily';
    case WebhookEndpointDisabled = 'webhook.endpoint_disabled';
    case ApiTokenExpiring = 'api.token_expiring';
    case ApiTokenAbuseSuspected = 'api.token_abuse_suspected';

    /** Olayın meta verisi (bir kez kurulur, süreç boyunca önbellekte durur). */
    public function spec(): EventSpec
    {
        /** @var array<string, EventSpec> $cache */
        static $cache = [];

        return $cache[$this->value] ??= $this->buildSpec();
    }

    /** Arayüz dilinde olay adı. */
    public function label(): string
    {
        return __('notification_events.'.$this->value.'.label');
    }

    /** Olay anahtarının alan bölümü (`license.expiring` -> `license`). */
    public function domain(): string
    {
        return explode('.', $this->value, 2)[0];
    }

    /** @return list<string> Katalogdaki tüm olay anahtarları */
    public static function keys(): array
    {
        return array_map(fn (self $event): string => $event->value, self::cases());
    }

    private function buildSpec(): EventSpec
    {
        $staff = ['database', 'broadcast', 'mail'];
        $admins = [UserRole::Owner, UserRole::Admin];
        $owner = [UserRole::Owner];

        return match ($this) {
            // --- Hesap ve güvenlik ---
            self::UserInvited => EventSpec::make('account', 'notice', ['user' => ['mail']], locked: true, vars: ['role', 'expires_hours'], action: 'set_password', sensitive: true),
            self::UserPasswordResetByAdmin => EventSpec::make('security', 'warning', ['user' => ['mail']], locked: true, vars: ['expires_minutes'], action: 'reset_password', sensitive: true),
            self::UserMfaReset => EventSpec::make('security', 'warning', ['user' => ['mail']], locked: true),
            self::UserLoginNewDevice => EventSpec::make('security', 'notice', ['user' => ['mail', 'database']], locked: true, vars: ['ip', 'agent']),
            self::UserLoginAlert => EventSpec::make('security', 'warning', ['user' => ['mail', 'database']], locked: true, vars: ['target_name']),
            self::UserLocked => EventSpec::make('security', 'warning', ['staff' => $staff], vars: ['target_name'], off: ['staff:mail'], roles: $admins),
            self::UserAccountLocked => EventSpec::make('security', 'warning', ['user' => ['mail']], locked: true, vars: ['unlock_minutes'], action: 'unlock', sensitive: true),
            self::UserEmailChanged => EventSpec::make('security', 'warning', ['user' => ['mail']], locked: true),
            self::SecuritySentinelTamper => EventSpec::make('security', 'critical', ['staff' => [...$staff, 'sms']], locked: true, roles: $owner),

            // --- Lisans sunucusu ---
            self::LicenseIssued => EventSpec::make('account', 'notice', ['customer' => ['mail']], locked: true, vars: ['customer.name', 'plan.name', 'license.hint', 'license.expires_at'], action: 'open'),
            self::LicenseActivated => EventSpec::make('account', 'info', ['customer' => ['mail']], vars: ['customer.name', 'license.hint', 'installation.domain']),
            self::LicenseExpiring => EventSpec::make('account', 'notice', ['customer' => ['mail'], 'staff' => ['database']], vars: ['customer.name', 'plan.name', 'license.hint', 'license.expires_at', 'license.days_left'], permission: Permission::LicensesView, action: 'renew'),
            self::LicenseExpired => EventSpec::make('account', 'warning', ['customer' => ['mail'], 'staff' => ['database', 'mail']], locked: ['customer'], vars: ['customer.name', 'plan.name', 'license.hint', 'license.expires_at'], permission: Permission::LicensesView, action: 'renew'),
            self::LicenseSuspended => EventSpec::make('account', 'warning', ['customer' => ['mail'], 'staff' => ['database', 'mail']], locked: ['customer'], vars: ['customer.name', 'license.hint', 'reason'], permission: Permission::LicensesView, action: 'open'),
            self::LicenseRevoked => EventSpec::make('account', 'warning', ['customer' => ['mail'], 'staff' => ['database', 'mail']], locked: ['customer'], vars: ['customer.name', 'license.hint', 'reason'], permission: Permission::LicensesView),
            self::LicenseDomainConflict => EventSpec::make('operations', 'warning', ['staff' => $staff], vars: ['customer.name', 'license.hint', 'domain'], permission: Permission::LicensesView, action: 'open', throttle: 60),
            self::LicenseActivationLimitReached => EventSpec::make('account', 'notice', ['customer' => ['mail'], 'staff' => ['database']], vars: ['customer.name', 'license.hint', 'limit'], permission: Permission::LicensesView),
            self::LicenseModuleRequested => EventSpec::make('operations', 'notice', ['staff' => $staff], vars: ['customer.name', 'module.name', 'installation.domain'], permission: Permission::LicenseModuleRequestsView, action: 'open'),
            self::LicenseModuleGranted => EventSpec::make('account', 'notice', ['customer' => ['mail']], locked: true, vars: ['customer.name', 'module.name', 'license.hint']),
            self::LicenseCheckFailureSpike => EventSpec::make('operations', 'warning', ['staff' => $staff], vars: ['failure_rate', 'window_minutes'], permission: Permission::LicenseCheckLogsView, action: 'open', throttle: 60),
            self::ReleasePublished => EventSpec::make('product', 'info', ['staff' => ['database'], 'customer' => ['mail']], vars: ['release.version', 'release.channel', 'release.notes'], permission: Permission::ReleasesView, action: 'open'),
            self::ReleaseWithdrawn => EventSpec::make('account', 'warning', ['staff' => $staff, 'customer' => ['mail']], vars: ['release.version', 'reason'], permission: Permission::ReleasesView),
            self::SigningKeyCheckFailed => EventSpec::make('security', 'critical', ['staff' => [...$staff, 'sms']], locked: true, vars: ['key.fingerprint', 'reason'], roles: $owner),
            self::SigningKeyRotationDue => EventSpec::make('security', 'warning', ['staff' => ['database', 'mail']], vars: ['key.fingerprint', 'key_age_days'], roles: $owner),

            // --- Ödeme, abonelik ve fatura ---
            self::PaymentSucceeded => EventSpec::make('billing', 'notice', ['customer' => ['mail']], locked: true, vars: ['customer.name', 'payment.amount', 'invoice.number', 'order.number'], action: 'open'),
            self::PaymentFailed => EventSpec::make('billing', 'warning', ['customer' => ['mail'], 'staff' => ['database']], locked: ['customer'], vars: ['customer.name', 'payment.amount', 'reason'], permission: Permission::PaymentsView, action: 'update_payment'),
            self::PaymentRefunded => EventSpec::make('billing', 'notice', ['customer' => ['mail'], 'staff' => ['database']], locked: ['customer'], vars: ['customer.name', 'payment.amount', 'invoice.number'], permission: Permission::PaymentsView),
            self::PaymentWebhookInvalid => EventSpec::make('billing', 'warning', ['staff' => ['database', 'mail']], vars: ['provider'], permission: Permission::PaymentsView, throttle: 15),
            self::PaymentMismatch => EventSpec::make('billing', 'critical', ['staff' => $staff], locked: true, vars: ['provider', 'order.number', 'expected_amount', 'received_amount'], permission: Permission::PaymentsView, action: 'open'),
            self::PaymentLedgerDrift => EventSpec::make('billing', 'critical', ['staff' => $staff], locked: true, vars: ['customer.name', 'currency', 'expected_amount', 'actual_amount', 'drift'], permission: Permission::PaymentsView, action: 'open', throttle: 60),
            self::SubscriptionRenewalUpcoming => EventSpec::make('billing', 'notice', ['customer' => ['mail']], vars: ['customer.name', 'plan.name', 'subscription.renews_at', 'payment.amount'], action: 'open'),
            self::SubscriptionTrialEnding => EventSpec::make('billing', 'notice', ['customer' => ['mail']], vars: ['customer.name', 'plan.name', 'subscription.trial_ends_at'], action: 'open'),
            self::SubscriptionRenewalFailed => EventSpec::make('billing', 'warning', ['customer' => ['mail', 'sms'], 'staff' => ['database']], off: ['customer:sms'], locked: ['customer'], vars: ['customer.name', 'plan.name', 'payment.amount', 'reason'], permission: Permission::SubscriptionsView, action: 'update_payment'),
            self::SubscriptionRenewed => EventSpec::make('billing', 'info', ['customer' => ['mail']], vars: ['customer.name', 'plan.name', 'subscription.renews_at', 'payment.amount']),
            self::SubscriptionCancelled => EventSpec::make('billing', 'notice', ['customer' => ['mail'], 'staff' => ['database']], locked: ['customer'], vars: ['customer.name', 'plan.name', 'subscription.ends_at'], permission: Permission::SubscriptionsView),
            self::BillingInvoiceIssued => EventSpec::make('billing', 'notice', ['customer' => ['mail']], locked: true, vars: ['customer.name', 'invoice.number', 'invoice.total', 'invoice.due_at'], action: 'open'),
            self::BillingInvoiceOverdue => EventSpec::make('billing', 'warning', ['customer' => ['mail'], 'staff' => ['database']], locked: ['customer'], vars: ['customer.name', 'invoice.number', 'invoice.total', 'invoice.due_at'], permission: Permission::InvoicesView, action: 'update_payment'),

            // --- Destek ---
            self::SupportTicketReceived => EventSpec::make('account', 'info', ['contact' => ['mail']], locked: true, vars: ['ticket.number', 'ticket.subject'], action: 'view_ticket'),
            self::SupportTicketLookup => EventSpec::make('account', 'info', ['contact' => ['mail']], locked: true, vars: [], action: 'view_ticket'),
            self::SupportTicketCreated => EventSpec::make('operations', 'notice', ['staff' => ['database', 'broadcast']], vars: ['ticket.number', 'ticket.subject', 'customer.name'], permission: Permission::TicketsView, action: 'open'),
            self::SupportTicketAssigned => EventSpec::make('operations', 'notice', ['user' => $staff], vars: ['ticket.number', 'ticket.subject', 'assigned_by'], action: 'open'),
            self::SupportTicketRepliedStaff => EventSpec::make('account', 'notice', ['contact' => ['mail']], locked: true, vars: ['ticket.number', 'ticket.subject', 'agent.name', 'reply.excerpt'], action: 'view_ticket'),
            self::SupportTicketRepliedCustomer => EventSpec::make('operations', 'notice', ['staff' => ['database', 'broadcast']], vars: ['ticket.number', 'ticket.subject', 'customer.name'], permission: Permission::TicketsView, action: 'open'),
            self::SupportTicketSlaWarning => EventSpec::make('operations', 'warning', ['staff' => $staff], vars: ['ticket.number', 'ticket.subject', 'sla.due_at'], permission: Permission::TicketsAssign, action: 'open', throttle: 30),
            self::SupportTicketSlaBreached => EventSpec::make('operations', 'critical', ['staff' => $staff], vars: ['ticket.number', 'ticket.subject', 'sla.due_at'], permission: Permission::TicketsAssign, action: 'open', throttle: 30),
            self::SupportTicketResolved => EventSpec::make('account', 'info', ['contact' => ['mail']], vars: ['ticket.number', 'ticket.subject'], action: 'view_ticket'),
            self::SupportCsatRequest => EventSpec::make('product', 'info', ['contact' => ['mail']], vars: ['ticket.number', 'ticket.subject'], action: 'rate'),

            // --- İzleme ---
            self::MonitoringInstallationDown => EventSpec::make('operations', 'critical', ['staff' => [...$staff, 'sms'], 'customer' => ['mail']], off: ['staff:sms', 'customer:mail'], vars: ['installation.name', 'installation.domain', 'since', 'reason'], permission: Permission::MonitoringView, action: 'open', throttle: 15),
            self::MonitoringInstallationDegraded => EventSpec::make('operations', 'warning', ['staff' => ['database', 'broadcast']], vars: ['installation.name', 'installation.domain', 'reason'], permission: Permission::MonitoringView, action: 'open', throttle: 30),
            self::MonitoringInstallationStale => EventSpec::make('operations', 'notice', ['staff' => ['database', 'broadcast']], vars: ['installation.name', 'installation.domain', 'last_seen_at'], permission: Permission::MonitoringView, action: 'open', throttle: 60),
            self::MonitoringInstallationFlapping => EventSpec::make('operations', 'warning', ['staff' => ['database', 'broadcast']], vars: ['installation.name', 'installation.domain', 'transitions'], permission: Permission::MonitoringView, action: 'open', throttle: 60),
            self::MonitoringInstallationRecovered => EventSpec::make('operations', 'info', ['staff' => $staff, 'customer' => ['mail']], off: ['staff:mail', 'customer:mail'], vars: ['installation.name', 'installation.domain', 'duration'], permission: Permission::MonitoringView, action: 'open'),
            self::MonitoringIncidentOpened => EventSpec::make('operations', 'warning', ['staff' => $staff, 'customer' => ['mail']], off: ['customer:mail'], vars: ['incident.title', 'incident.summary'], permission: Permission::IncidentsView, action: 'open'),
            self::MonitoringIncidentResolved => EventSpec::make('operations', 'info', ['staff' => $staff, 'customer' => ['mail']], off: ['staff:mail', 'customer:mail'], vars: ['incident.title', 'incident.summary'], permission: Permission::IncidentsView, action: 'open'),

            // --- SEO, PWA ve sistem ---
            self::SeoSecurityTxtExpiring => EventSpec::make('operations', 'warning', ['staff' => ['database', 'mail']], vars: ['expires_at', 'days_left'], permission: Permission::GeoFilesManage, action: 'open'),
            self::SeoAuditRegression => EventSpec::make('operations', 'notice', ['staff' => ['database']], vars: ['issue_count'], permission: Permission::SettingsSeoManage, action: 'open'),
            self::PwaHealthDegraded => EventSpec::make('operations', 'notice', ['staff' => ['database']], vars: ['issue_count'], permission: Permission::SettingsPwaManage, action: 'open'),
            self::SystemQueueFailuresHigh => EventSpec::make('operations', 'warning', ['staff' => $staff], vars: ['failed_count', 'threshold'], roles: $admins, action: 'open', throttle: 60),
            self::SystemMailFailoverActivated => EventSpec::make('operations', 'warning', ['staff' => $staff], vars: ['from_driver', 'to_driver'], roles: $admins, throttle: 60),
            self::SystemMailBounceRateHigh => EventSpec::make('operations', 'warning', ['staff' => $staff], vars: ['bounce_rate', 'threshold'], roles: $admins, throttle: 360),
            self::SystemSmsBalanceLow => EventSpec::make('operations', 'warning', ['staff' => ['database', 'mail']], vars: ['balance', 'threshold'], roles: $admins, throttle: 360),
            self::SystemSmsFailureSpike => EventSpec::make('operations', 'warning', ['staff' => ['database', 'mail']], vars: ['failure_rate'], roles: $admins, throttle: 60),
            self::SystemSchedulerStalled => EventSpec::make('operations', 'critical', ['staff' => ['database', 'mail']], vars: ['last_seen_at'], roles: $owner, throttle: 60),
            self::SystemBackupFailed => EventSpec::make('operations', 'warning', ['staff' => $staff], vars: ['backup.name', 'reason'], roles: $admins, action: 'open', throttle: 60),
            self::SystemHealthCheckFailed => EventSpec::make('operations', 'warning', ['staff' => $staff], vars: ['check.name', 'reason'], roles: $admins, action: 'open', throttle: 30),
            self::SystemDiskSpaceLow => EventSpec::make('operations', 'warning', ['staff' => ['database', 'mail']], vars: ['usage_percent', 'threshold'], roles: $admins, throttle: 360),
            self::SystemDigestDaily => EventSpec::make('operations', 'notice', ['staff' => ['mail']], vars: ['digest.count', 'digest.items'], roles: $admins),
            self::WebhookEndpointDisabled => EventSpec::make('operations', 'warning', ['staff' => ['database', 'mail']], vars: ['endpoint.name', 'reason'], permission: Permission::WebhooksView, action: 'open'),
            self::ApiTokenExpiring => EventSpec::make('operations', 'notice', ['user' => ['database', 'mail']], vars: ['token.name', 'token.expires_at', 'days_left'], action: 'open'),
            self::ApiTokenAbuseSuspected => EventSpec::make('operations', 'warning', ['staff' => ['database', 'mail']], vars: ['token.name', 'ip', 'attempts'], roles: $admins, throttle: 60),
        };
    }
}
