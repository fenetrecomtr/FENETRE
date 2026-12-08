<?php

namespace App\Services\Billing\Gateways\Webhooks;

use App\Models\Billing\PaymentEvent;

/** Webhook kaydı sonucu: olay satırı ve daha önce alınmış (yinelenen) olay olup olmadığı. */
final readonly class IngestResult
{
    public function __construct(public PaymentEvent $event, public bool $duplicate) {}
}
