<?php

namespace App\Contracts\Billing;

use App\Enums\Billing\GatewayKey;
use App\Services\Billing\Gateways\Data\ChargeRequest;
use App\Services\Billing\Gateways\Data\CheckoutRequest;
use App\Services\Billing\Gateways\Data\CheckoutSession;
use App\Services\Billing\Gateways\Data\MethodSnapshot;
use App\Services\Billing\Gateways\Data\PaymentSnapshot;
use App\Services\Billing\Gateways\Data\RefundRequest;
use App\Services\Billing\Gateways\Data\RefundSnapshot;
use App\Services\Billing\Gateways\Data\SetupRequest;
use App\Services\Billing\Gateways\Data\VerifiedWebhook;
use App\Services\Billing\Gateways\Exceptions\GatewayRejected;
use App\Services\Billing\Gateways\Exceptions\GatewayUnavailable;
use App\Services\Billing\Gateways\Exceptions\InvalidWebhookSignature;
use Illuminate\Http\Request;

/**
 * Ödeme sağlayıcısı sözleşmesi. Sürücüler (iyzico, Stripe, test sürücüsü) bu arayüzü uygular; abonelik ve ödeme
 * mantığı sağlayıcıdan bağımsız kalır. Kart verisi sistemimize girmez: ödeme yalnız barındırılan sayfada alınır.
 *
 * Hata sözleşmesi: iletişim/geçici hatalar `GatewayUnavailable` (yeniden denenebilir), sağlayıcının kalıcı reddi
 * `GatewayRejected` fırlatır. Tutarlar ondalık metindir; küçük birime çevirme yalnız sürücü içinde yapılır.
 */
interface PaymentGateway
{
    public function key(): GatewayKey;

    /** Sürücü bu para biriminde tahsilat yapabilir mi? */
    public function supports(string $currency): bool;

    /**
     * Barındırılan ödeme sayfası oturumu açar.
     *
     * @throws GatewayUnavailable
     * @throws GatewayRejected
     */
    public function createCheckout(CheckoutRequest $request): CheckoutSession;

    /**
     * Sağlayıcıdan ödemenin güncel ve yetkili durumunu okur (webhook veya dönüş sayfası kanıt sayılmaz).
     *
     * @throws GatewayUnavailable
     * @throws GatewayRejected
     */
    public function retrievePayment(string $providerReference): PaymentSnapshot;

    /**
     * Kayıtlı yöntemle kullanıcısız (off-session) çekim yapar; ek doğrulama gerekirse `requires_action` döner.
     *
     * @throws GatewayUnavailable
     * @throws GatewayRejected
     */
    public function chargeStoredMethod(ChargeRequest $request): PaymentSnapshot;

    /**
     * Kart ekleme/güncelleme için barındırılan oturum açar.
     *
     * @throws GatewayUnavailable
     * @throws GatewayRejected
     */
    public function createMethodSetup(SetupRequest $request): CheckoutSession;

    /**
     * Tamamlanmış kart ekleme oturumunda saklanan yöntemi sağlayıcıdan okur (webhook gövdesi kanıt sayılmaz).
     * Oturum tamamlanmamışsa ya da sürücü ayrı kart ekleme akışı sunmuyorsa `GatewayRejected` fırlatır.
     *
     * @throws GatewayUnavailable
     * @throws GatewayRejected
     */
    public function retrieveMethodSetup(string $providerSessionReference): MethodSnapshot;

    /**
     * @throws GatewayUnavailable
     * @throws GatewayRejected
     */
    public function refund(RefundRequest $request): RefundSnapshot;

    /**
     * Açık ödeme oturumunu iptal eder (süresi dolan sipariş).
     *
     * @throws GatewayUnavailable
     */
    public function cancelCheckout(string $providerSessionReference): void;

    /**
     * Ham gövde üzerinden imzayı doğrular ve olayı normalleştirir.
     *
     * @throws InvalidWebhookSignature
     */
    public function verifyWebhook(Request $request): VerifiedWebhook;
}
