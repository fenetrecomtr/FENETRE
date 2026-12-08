<?php

namespace App\Services\Billing\Gateways\Processing;

use App\Enums\Billing\GatewayKey;
use App\Enums\Billing\PaymentMethodStatus;
use App\Models\Billing\Payment;
use App\Models\Billing\PaymentMethod;
use App\Services\Billing\Gateways\Data\MethodSnapshot;
use App\Services\Billing\Gateways\Data\PaymentSnapshot;

/**
 * Sağlayıcının verdiği yeniden kullanılabilir yöntem belirtecini kaydeder (kart verisi DEĞİL: yalnız belirteç, marka,
 * son dört hane, son kullanma). Aynı belirteç ikinci kez kaydedilmez. Belirteç iki yoldan gelir: başarılı ödeme
 * (`register`) ve portaldaki kart ekleme/güncelleme oturumu (`registerFromSetup`).
 */
final class PaymentMethodRegistrar
{
    public function register(Payment $payment, PaymentSnapshot $snapshot): ?PaymentMethod
    {
        if ($snapshot->methodReference === null) {
            return null;
        }

        return $this->store($payment->customer_id, $payment->gateway, new MethodSnapshot(
            $snapshot->methodReference,
            $snapshot->customerReference,
            $snapshot->cardBrand,
            $snapshot->cardLast4,
            $snapshot->cardExpMonth,
            $snapshot->cardExpYear,
        ));
    }

    /** Kart ekleme oturumundan gelen yöntemi müşteriye kaydeder ve müşterinin varsayılan yöntemi yapar. */
    public function registerFromSetup(int $customerId, GatewayKey $gateway, MethodSnapshot $snapshot): PaymentMethod
    {
        $method = $this->store($customerId, $gateway, $snapshot);

        if (! $method->is_default) {
            PaymentMethod::query()->where('customer_id', $customerId)->where('is_default', true)->update(['is_default' => false]);
            $method->forceFill(['is_default' => true])->save();
        }

        return $method;
    }

    private function store(int $customerId, GatewayKey $gateway, MethodSnapshot $snapshot): PaymentMethod
    {
        $hash = PaymentMethod::hashFor($snapshot->methodReference);
        $method = PaymentMethod::query()->where('gateway', $gateway->value)->where('provider_method_hash', $hash)->first();

        if ($method !== null) {
            return $method;
        }

        $hasDefault = PaymentMethod::query()->where('customer_id', $customerId)->where('status', PaymentMethodStatus::Active->value)->where('is_default', true)->exists();

        $method = new PaymentMethod;
        $method->forceFill([
            'customer_id' => $customerId,
            'gateway' => $gateway,
            'provider_customer_ref' => $snapshot->customerReference,
            'provider_method_ref' => $snapshot->methodReference,
            'provider_method_hash' => $hash,
            'brand' => $snapshot->brand,
            'last4' => $snapshot->last4,
            'exp_month' => $snapshot->expMonth,
            'exp_year' => $snapshot->expYear,
            'is_default' => ! $hasDefault,
            'status' => PaymentMethodStatus::Active,
        ])->save();

        return $method;
    }

    /**
     * Sağlayıcının kartı kendiliğinden güncellemesi (yenilenen kart): kayıtlı yöntemin görünür bilgileri tazelenir.
     *
     * @return bool Yöntem bulunup güncellendiyse true
     */
    public function refresh(GatewayKey $gateway, MethodSnapshot $snapshot): bool
    {
        $method = PaymentMethod::query()->where('gateway', $gateway->value)->where('provider_method_hash', PaymentMethod::hashFor($snapshot->methodReference))->first();

        if ($method === null) {
            return false;
        }

        $method->forceFill(array_filter([
            'brand' => $snapshot->brand,
            'last4' => $snapshot->last4,
            'exp_month' => $snapshot->expMonth,
            'exp_year' => $snapshot->expYear,
        ], fn (mixed $value): bool => $value !== null))->save();

        return true;
    }
}
