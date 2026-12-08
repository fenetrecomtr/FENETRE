<?php

namespace App\Services\Billing\Gateways\Processing;

use App\Enums\Billing\CollectionMethod;
use App\Enums\Billing\GatewayKey;
use App\Models\Billing\Subscription;
use App\Models\Customer;
use App\Services\Billing\Gateways\Data\MethodSnapshot;
use App\Services\Billing\Gateways\Exceptions\GatewayRejected;
use App\Services\Billing\Gateways\GatewayRouter;
use App\Services\Billing\Subscriptions\DunningService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Sağlayıcının ödeme yöntemi olaylarını kayıtlara işler.
 *  - Kart ekleme/güncelleme oturumu tamamlandığında yöntem sağlayıcıdan okunur, müşterinin varsayılanı yapılır ve
 *    oturumu başlatan aboneliğe bağlanır (gecikmedeki abonelik hemen yeni yöntemle denenir).
 *  - Sağlayıcı kartı kendiliğinden güncellediğinde (yenilenen kart) kayıtlı yöntemin görünür bilgileri tazelenir.
 * Karar webhook gövdesine değil, sağlayıcıdan yeniden okunan yönteme göre verilir.
 */
final class PaymentMethodUpdater
{
    public function __construct(
        private readonly GatewayRouter $gateways,
        private readonly PaymentMethodRegistrar $registrar,
        private readonly DunningService $dunning,
    ) {}

    /**
     * @param  array<string, mixed>  $setup  `customer_public_id` ve (varsa) `subscription_public_id`
     */
    public function completeSetup(GatewayKey $gateway, string $sessionReference, array $setup): ApplyResult
    {
        $customer = isset($setup['customer_public_id']) ? Customer::query()->where('public_id', (string) $setup['customer_public_id'])->first() : null;

        if ($customer === null) {
            return ApplyResult::unchanged();
        }

        try {
            $snapshot = $this->gateways->forKey($gateway)->retrieveMethodSetup($sessionReference);
        } catch (GatewayRejected $exception) {
            // Oturum tamamlanmamış/iptal: kaydedilecek yöntem yok (geçici sağlayıcı hatası istisna olarak yükselir ve olay yeniden denenir).
            Log::info('billing.method_setup_not_completed', ['customer' => $customer->public_id, 'error' => $exception::class]);

            return ApplyResult::unchanged();
        }

        $subscription = DB::transaction(function () use ($gateway, $customer, $snapshot, $setup): ?Subscription {
            $method = $this->registrar->registerFromSetup($customer->id, $gateway, $snapshot);
            $subscription = isset($setup['subscription_public_id'])
                ? Subscription::query()->lockForUpdate()->where('public_id', (string) $setup['subscription_public_id'])->where('customer_id', $customer->id)->first()
                : null;

            $subscription?->forceFill(['default_payment_method_id' => $method->id, 'collection_method' => CollectionMethod::ChargeAutomatically])->save();

            return $subscription;
        });

        if ($subscription !== null) {
            $this->dunning->retryWithNewMethod($subscription->refresh());
        }

        return ApplyResult::applied();
    }

    /** Sağlayıcının kartı kendiliğinden güncellemesi: yalnız bizde kayıtlı yöntem tazelenir. */
    public function refresh(GatewayKey $gateway, MethodSnapshot $snapshot): ApplyResult
    {
        return $this->registrar->refresh($gateway, $snapshot) ? ApplyResult::applied() : ApplyResult::unchanged();
    }
}
