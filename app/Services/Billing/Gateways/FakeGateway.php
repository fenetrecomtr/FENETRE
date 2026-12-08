<?php

namespace App\Services\Billing\Gateways;

use App\Contracts\Billing\PaymentGateway;
use App\Enums\Billing\GatewayEventType;
use App\Enums\Billing\GatewayKey;
use App\Enums\Billing\PaymentStatus;
use App\Enums\Billing\RefundStatus;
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
use App\Services\Billing\Gateways\Exceptions\InvalidWebhookSignature;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Yalnız yerel/test ortamı için bellek içi, deterministik sağlayıcı (üretimde `GatewayRouter` bunu reddeder).
 * Kayıtlı yöntem belirteci sonucu belirler: `fake_ok` başarılı, `fake_fail` ret, `fake_expired` kalıcı ret,
 * `fake_3ds` ek doğrulama. Oturum sonuçları `settle()` ile testten belirlenir.
 */
final class FakeGateway implements PaymentGateway
{
    /** @var array<string, array{amount: string, currency: string, status: PaymentStatus, payment: string, save: bool}> */
    private static array $sessions = [];

    /** Son açılan ödeme oturumu isteği (testler kayıt/alıcı alanlarını doğrular). */
    public static ?CheckoutRequest $lastCheckout = null;

    /** Bir sonraki iade çağrısında fırlatılacak hata (zaman aşımı/ret benzetimi); fırlatıldıktan sonra temizlenir. */
    public static ?\Throwable $refundError = null;

    /** @var list<string> Açılan oturumların sırası (testler doğrular) */
    public static array $created = [];

    /** @var list<string> Yapılan çekim/iade çağrıları */
    public static array $calls = [];

    /** @var array<string, MethodSnapshot> Tamamlanmış kart ekleme oturumları (oturum referansı => yöntem) */
    private static array $setups = [];

    /** Kart ekleme oturumunu tamamlanmış yapar (testten). */
    public static function completeSetup(string $sessionReference, MethodSnapshot $method): void
    {
        self::$setups[$sessionReference] = $method;
    }

    public static function reset(): void
    {
        self::$setups = [];
        self::$lastCheckout = null;
        self::$refundError = null;
        self::$sessions = [];
        self::$created = [];
        self::$calls = [];
    }

    /** Açık oturumun sonucunu belirler (örn. ödeme başarılı). */
    public static function settle(string $sessionReference, PaymentStatus $status): void
    {
        self::$sessions[$sessionReference]['status'] = $status;
    }

    /** Webhook imza gizli anahtarı: uygulama anahtarından türetilir, ayrı bir sır tutulmaz. */
    public static function secret(): string
    {
        return hash('sha256', 'fake-gateway|'.config('app.key'));
    }

    /** Verilen gövde için geçerli imza başlığı değeri. */
    public static function sign(string $body): string
    {
        return hash_hmac('sha256', $body, self::secret());
    }

    public function key(): GatewayKey
    {
        return GatewayKey::Fake;
    }

    public function supports(string $currency): bool
    {
        return in_array(strtoupper($currency), (array) config('billing.gateway_routes.fake', ['TRY', 'EUR', 'USD']), true);
    }

    public function createCheckout(CheckoutRequest $request): CheckoutSession
    {
        $reference = 'fake_cs_'.$request->paymentPublicId;
        self::$sessions[$reference] = ['amount' => $request->amount, 'currency' => strtoupper($request->currency), 'status' => PaymentStatus::Created, 'payment' => 'fake_pay_'.$request->paymentPublicId, 'save' => $request->saveMethod];
        self::$lastCheckout = $request;
        self::$created[] = $reference;

        return new CheckoutSession('https://gateway.invalid/pay/'.$reference, $reference);
    }

    public function retrievePayment(string $providerReference): PaymentSnapshot
    {
        $session = self::$sessions[$providerReference] ?? null;

        if ($session === null) {
            throw new GatewayRejected('Bilinmeyen sahte oturum.');
        }

        $ok = $session['status'] === PaymentStatus::Succeeded;

        return new PaymentSnapshot(
            $session['status'], $session['amount'], $session['currency'], $session['payment'], $providerReference,
            $ok ? 'visa' : null, $ok ? '4242' : null, null,
            $session['status'] === PaymentStatus::Failed ? FailureCode::CARD_DECLINED : null, null,
            $ok && $session['save'] ? 'fake_ok' : null, null, $ok ? CarbonImmutable::now() : null, $ok && $session['save'] ? 'fake_customer' : null, $ok ? 12 : null, $ok ? (int) now()->addYears(3)->format('Y') : null,
        );
    }

    public function chargeStoredMethod(ChargeRequest $request): PaymentSnapshot
    {
        self::$calls[] = 'charge:'.$request->paymentPublicId.':'.$request->methodReference;

        [$status, $code] = match ($request->methodReference) {
            'fake_ok' => [PaymentStatus::Succeeded, null],
            'fake_3ds' => [PaymentStatus::RequiresAction, FailureCode::AUTHENTICATION_REQUIRED],
            'fake_expired' => [PaymentStatus::Failed, FailureCode::CARD_EXPIRED],
            default => [PaymentStatus::Failed, FailureCode::CARD_DECLINED],
        };

        return new PaymentSnapshot($status, $request->amount, strtoupper($request->currency), 'fake_pay_'.$request->paymentPublicId, null, 'visa', '4242', null, $code, null, null, null, $status === PaymentStatus::Succeeded ? CarbonImmutable::now() : null);
    }

    public function createMethodSetup(SetupRequest $request): CheckoutSession
    {
        return new CheckoutSession('https://gateway.invalid/setup', 'fake_setup');
    }

    public function retrieveMethodSetup(string $providerSessionReference): MethodSnapshot
    {
        return self::$setups[$providerSessionReference] ?? throw new GatewayRejected('Sahte kart ekleme oturumu tamamlanmamış.');
    }

    public function refund(RefundRequest $request): RefundSnapshot
    {
        self::$calls[] = 'refund:'.$request->refundPublicId;

        if (self::$refundError !== null) {
            $error = self::$refundError;
            self::$refundError = null;

            throw $error;
        }

        return new RefundSnapshot('fake_rf_'.$request->refundPublicId, RefundStatus::Succeeded, $request->amount, strtoupper($request->currency));
    }

    public function cancelCheckout(string $providerSessionReference): void
    {
        self::$calls[] = 'cancel:'.$providerSessionReference;
    }

    /**
     * Gövde: `{"id","type","payment_public_id","payment_ref","session_ref"}`; imza `X-Fake-Signature` başlığındadır.
     *
     * @param  Request  $request
     */
    public function verifyWebhook(object $request): VerifiedWebhook
    {
        $body = (string) $request->getContent();
        $signature = $request->header('X-Fake-Signature');
        $event = json_decode($body, true);

        if (! is_string($signature) || ! hash_equals(self::sign($body), $signature) || ! is_array($event) || ! isset($event['id'], $event['type'])) {
            throw new InvalidWebhookSignature('Sahte webhook imzası geçersiz.');
        }

        return new VerifiedWebhook(
            GatewayKey::Fake, (string) $event['id'], (string) $event['type'], GatewayEventType::tryFrom((string) $event['type']),
            $event['payment_ref'] ?? null, $event['session_ref'] ?? null, $event['payment_public_id'] ?? null,
            CarbonImmutable::now(), (array) ($event['payload'] ?? []),
        );
    }
}
