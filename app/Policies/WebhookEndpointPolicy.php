<?php

namespace App\Policies;

/** Webhook uç noktaları (`webhooks.*`): görme, oluşturma, düzenleme ve silme izne bağlıdır. */
class WebhookEndpointPolicy extends PermissionPolicy
{
    protected function group(): string
    {
        return 'webhooks';
    }
}
