<?php

namespace App\Services\Webhooks;

use App\Enums\Comms\NotificationEvent;

/**
 * Webhook ile dışarı bildirilebilen olaylar: bildirim olay kataloğunun (`NotificationEvent`) bilinçli bir alt kümesi.
 * Değer, katalogdaki olay anahtarıyla aynıdır; böylece her iki taraf aynı adı kullanır. Katalogdaki iç/operasyonel
 * olaylar (oturum, güvenlik, imza anahtarı vb.) dışarı verilmez. `webhook.test` yalnız "Test Olayı Gönder" içindir, abone olunamaz.
 */
enum WebhookEventType: string
{
    case LicenseIssued = 'license.issued';
    case LicenseActivated = 'license.activated';
    case LicenseExpiring = 'license.expiring';
    case LicenseExpired = 'license.expired';
    case LicenseSuspended = 'license.suspended';
    case LicenseRevoked = 'license.revoked';
    case LicenseModuleGranted = 'license.module_granted';
    case ReleasePublished = 'release.published';
    case PaymentSucceeded = 'payment.succeeded';
    case PaymentFailed = 'payment.failed';
    case PaymentRefunded = 'payment.refunded';
    case SubscriptionRenewed = 'subscription.renewed';
    case SubscriptionRenewalFailed = 'subscription.renewal_failed';
    case SubscriptionCancelled = 'subscription.cancelled';
    case InvoiceIssued = 'billing.invoice_issued';
    case InvoiceOverdue = 'billing.invoice_overdue';
    case TicketCreated = 'support.ticket_created';
    case TicketCustomerReplied = 'support.ticket_replied_customer';

    /** Yalnız uç doğrulaması için gönderilen örnek olay; abonelik listesinde yer almaz. */
    case Test = 'webhook.test';

    /** Abone olunabilir olaylar (test olayı hariç). */
    public function isSubscribable(): bool
    {
        return $this !== self::Test;
    }

    /**
     * @return list<self>
     */
    public static function subscribable(): array
    {
        return array_values(array_filter(self::cases(), static fn (self $event): bool => $event->isSubscribable()));
    }

    /** Bildirim kataloğundaki eşi varsa onu, yoksa null. */
    public static function fromNotificationEvent(NotificationEvent $event): ?self
    {
        return self::tryFrom($event->value);
    }

    /** Olayın alan grubu (`license`, `payment` ...); form gruplaması içindir. */
    public function group(): string
    {
        return explode('.', $this->value, 2)[0];
    }

    public function label(): string
    {
        return __('api.webhooks.events.'.$this->value);
    }
}
