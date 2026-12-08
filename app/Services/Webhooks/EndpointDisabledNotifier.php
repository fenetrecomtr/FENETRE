<?php

namespace App\Services\Webhooks;

use App\Models\Api\WebhookEndpoint;
use App\Services\Integration\Signals\SystemSignals;

/**
 * Uç otomatik pasifleştiğinde yöneticilere haber verir. Bildirim TEK hattan (`NotificationDispatcher`, katalog olayı
 * `webhook.endpoint_disabled`) gider: kullanıcı tercihi, fırtına bastırması ve şablon kuralları uygulanır. Aynı kapanışı
 * zamanlanmış tarama (`WebhookDisabledSweep`) da bildirmeye çalışır; ikisi aynı tekilleştirme anahtarını kullandığından
 * yöneticiye tek bildirim gider.
 */
class EndpointDisabledNotifier
{
    public function __construct(private readonly SystemSignals $signals) {}

    public function notify(WebhookEndpoint $endpoint): void
    {
        $this->signals->webhookEndpointDisabled($endpoint);
    }
}
