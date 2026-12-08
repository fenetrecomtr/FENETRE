<?php

namespace App\Services\Webhooks;

use RuntimeException;

/** Webhook hedefi güvenlik kuralına (SSRF koruması) takıldı. `reason` kararlı bir koddur (`api.webhooks.url_errors.*`). */
class UnsafeWebhookUrl extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct(__('api.webhooks.url_errors.'.$reason));
    }
}
