<?php

namespace App\Services\Billing\Gateways\Data;

use App\Enums\Billing\PaymentStatus;
use Carbon\CarbonImmutable;

/** Sağlayıcıdan okunan ödemenin güncel ve yetkili durumu. */
final readonly class PaymentSnapshot
{
    public function __construct(
        public PaymentStatus $status,
        public string $amount,
        public string $currency,
        public ?string $providerPaymentReference = null,
        public ?string $providerSessionReference = null,
        public ?string $cardBrand = null,
        public ?string $cardLast4 = null,
        public ?bool $threeDs = null,
        public ?string $failureCode = null,
        public ?string $failureMessage = null,
        /** Kayıtlı yöntem token'ı (varsa); yalnız şifreli saklanır, günlüğe yazılmaz. */
        public ?string $methodReference = null,
        public ?string $feeAmount = null,
        public ?CarbonImmutable $paidAt = null,
        /** Sağlayıcıdaki müşteri/kart kullanıcısı referansı (kayıtlı yöntemle çekim için gerekir). */
        public ?string $customerReference = null,
        public ?int $cardExpMonth = null,
        public ?int $cardExpYear = null,
    ) {}
}
