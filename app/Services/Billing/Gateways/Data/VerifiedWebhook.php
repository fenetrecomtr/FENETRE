<?php

namespace App\Services\Billing\Gateways\Data;

use App\Enums\Billing\GatewayEventType;
use App\Enums\Billing\GatewayKey;
use Carbon\CarbonImmutable;

/**
 * İmzası doğrulanmış, sağlayıcıdan bağımsız hâle getirilmiş webhook olayı. `eventType` null ise olay tanınmayan bir
 * türdür (kaydı tutulur, işlenmez). Karar olay gövdesine değil, sağlayıcıdan yeniden okunan nesneye göre verilir.
 */
final readonly class VerifiedWebhook
{
    /** @param  array<string, mixed>  $payload  Hassas veri içermeyen sağlayıcı gövdesi */
    public function __construct(
        public GatewayKey $gateway,
        public string $providerEventId,
        public string $providerEventType,
        public ?GatewayEventType $eventType,
        public ?string $providerPaymentReference,
        public ?string $providerSessionReference,
        public ?string $paymentPublicId,
        public ?CarbonImmutable $createdAt,
        public array $payload,
    ) {}
}
