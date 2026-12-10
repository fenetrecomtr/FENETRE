<?php

namespace App\Services\Billing\Gateways;

use App\Contracts\Billing\PaymentGateway;
use App\Enums\Billing\GatewayKey;
use LogicException;

/**
 * Para birimine göre sürücü seçer (`config('billing.gateway_routes')`: sağlayıcı => para birimleri). Para birimine
 * sürücü yoksa o para biriminde tahsilat kapalıdır. Test sürücüsü yalnız yerel/test ortamında çözülür.
 * Canlı olmayan modda canlı anahtarlar reddedilir (yanlışlıkla gerçek çekim engeli).
 */
final class GatewayRouter
{
    /** Sağlayıcı anahtarı => sürücü sınıfı. */
    private const DRIVERS = [
        'iyzico' => IyzicoGateway::class,
        'stripe' => StripeGateway::class,
        'fake' => FakeGateway::class,
    ];

    /** Para birimini tahsil edebilecek sürücü; yoksa null. */
    public function forCurrency(string $currency): ?PaymentGateway
    {
        foreach ((array) config('billing.gateway_routes') as $key => $currencies) {
            if (in_array(strtoupper($currency), array_map('strtoupper', (array) $currencies), true) && $this->available((string) $key)) {
                return $this->forKey(GatewayKey::from((string) $key));
            }
        }

        return null;
    }

    /**
     * Para birimini tahsil edecek sağlayıcı anahtarı (sürücü örneği oluşturmadan; para birimine yönlendirilmiş
     * kullanılabilir sürücü yoksa hata verir).
     *
     * @throws LogicException
     */
    public function keyForCurrency(string $currency): GatewayKey
    {
        foreach ((array) config('billing.gateway_routes') as $key => $currencies) {
            if ($this->available((string) $key) && in_array(strtoupper($currency), array_map('strtoupper', (array) $currencies), true)) {
                return GatewayKey::from((string) $key);
            }
        }

        throw new LogicException(sprintf('"%s" para birimi için ödeme sürücüsü tanımlı değil.', $currency));
    }

    /** @throws LogicException Sürücü bu ortamda kullanılamıyorsa */
    public function forKey(GatewayKey $key): PaymentGateway
    {
        if (! $this->available($key->value)) {
            throw new LogicException(sprintf('"%s" ödeme sürücüsü bu ortamda kullanılamaz.', $key->value));
        }

        $this->guardLiveKeys($key);

        return app(self::DRIVERS[$key->value]);
    }

    /** Sürücü tanımlı ve ortam için uygun mu? (test sürücüsü üretimde kapalıdır) */
    public function available(string $key): bool
    {
        return isset(self::DRIVERS[$key]) && ($key !== 'fake' || app()->environment(['local', 'testing']));
    }

    /** Anahtar ortamı mod ile uyuşmalı: canlı olmayan modda canlı anahtar, canlı modda test/sandbox anahtarı kullanılamaz. */
    private function guardLiveKeys(GatewayKey $key): void
    {
        $secret = (string) config($key === GatewayKey::Stripe ? 'billing.gateways.stripe.secret_key' : 'billing.gateways.iyzico.secret_key');
        $isSandboxEndpoint = str_contains((string) config('billing.gateways.iyzico.base_url'), 'sandbox');

        if (config('billing.live_mode')) {
            if (($key === GatewayKey::Stripe && str_starts_with($secret, 'sk_test_')) || ($key === GatewayKey::Iyzico && $isSandboxEndpoint)) {
                throw new LogicException('Canlı modda test/sandbox ödeme anahtarı kullanılamaz (BILLING_LIVE_MODE).');
            }

            return;
        }

        $iyzicoLive = $key === GatewayKey::Iyzico && ! $isSandboxEndpoint;

        if (($key === GatewayKey::Stripe && str_starts_with($secret, 'sk_live_')) || $iyzicoLive) {
            throw new LogicException('Canlı olmayan modda canlı ödeme anahtarı kullanılamaz (BILLING_LIVE_MODE).');
        }
    }
}
