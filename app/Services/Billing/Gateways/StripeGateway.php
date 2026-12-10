<?php

namespace App\Services\Billing\Gateways;

use App\Contracts\Billing\MoneyCalculator;
use App\Contracts\Billing\PaymentGateway;
use App\Enums\Billing\GatewayEventType;
use App\Enums\Billing\GatewayKey;
use App\Enums\Billing\PaymentStatus;
use App\Enums\Billing\RefundStatus;
use App\Services\Billing\Gateways\Concerns\CallsProvider;
use App\Services\Billing\Gateways\Data\ChargeRequest;
use App\Services\Billing\Gateways\Data\CheckoutItem;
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
use App\Support\Lang\Locales;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;

/**
 * Stripe sürücüsü (EUR/USD): barındırılan Checkout sayfası, kayıtlı yöntemle kullanıcısız çekim, iade ve itiraz olayları.
 * Resmî SDK kullanılmaz; yalnız Laravel `Http` istemcisi. Kart verisi sistemimize girmez (Checkout yönlendirmesi).
 *
 * Her yazma isteği `Idempotency-Key` taşır (anahtar bizim `public_id` değerimizdir), bu yüzden yeniden deneme güvenlidir.
 * Karar, webhook gövdesine değil sağlayıcıdan yeniden okunan nesneye göre verilir.
 */
final class StripeGateway implements PaymentGateway
{
    use CallsProvider;

    /** Webhook olay türü => normalleştirilmiş tür (nesne içeriğine bağlı olanlar `eventType()` içinde ayrıca ele alınır). */
    private const EVENT_MAP = [
        'checkout.session.async_payment_succeeded' => GatewayEventType::PaymentSucceeded,
        'checkout.session.async_payment_failed' => GatewayEventType::PaymentFailed,
        'checkout.session.expired' => GatewayEventType::PaymentCancelled,
        'payment_intent.succeeded' => GatewayEventType::PaymentSucceeded,
        'payment_intent.payment_failed' => GatewayEventType::PaymentFailed,
        'payment_intent.requires_action' => GatewayEventType::PaymentRequiresAction,
        'payment_intent.canceled' => GatewayEventType::PaymentCancelled,
        'charge.dispute.created' => GatewayEventType::DisputeOpened,
        'charge.dispute.updated' => GatewayEventType::DisputeUpdated,
        'charge.dispute.closed' => GatewayEventType::DisputeClosed,
        'payment_method.attached' => GatewayEventType::PaymentMethodUpdated,
        'payment_method.automatically_updated' => GatewayEventType::PaymentMethodUpdated,
    ];

    public function __construct(private readonly MoneyCalculator $money) {}

    public function key(): GatewayKey
    {
        return GatewayKey::Stripe;
    }

    public function supports(string $currency): bool
    {
        return in_array(strtoupper($currency), (array) config('billing.gateway_routes.stripe', []), true);
    }

    public function createCheckout(CheckoutRequest $request): CheckoutSession
    {
        $currency = strtolower($request->currency);
        $form = [
            'mode' => 'payment',
            'success_url' => $request->returnUrl,
            'cancel_url' => $request->cancelUrl,
            'customer_email' => $request->customerEmail,
            'client_reference_id' => $request->paymentPublicId,
            'locale' => $this->locale($request->locale),
            'line_items' => $this->lineItems($request, $currency),
            'metadata' => $request->metadata + ['payment_public_id' => $request->paymentPublicId],
            'payment_intent_data' => [
                'metadata' => $request->metadata + ['payment_public_id' => $request->paymentPublicId],
            ],
        ];

        if ($request->customerReference !== null) {
            // Mevcut Stripe müşterisi: yeni kart aynı kaydın altına eklenir (`customer` ile `customer_email` birlikte verilemez).
            unset($form['customer_email']);
            $form['customer'] = $request->customerReference;
        } elseif ($request->saveMethod) {
            $form['customer_creation'] = 'always';
        }

        if ($request->saveMethod) {
            $form['payment_intent_data']['setup_future_usage'] = 'off_session';
        }

        $session = $this->post('/checkout/sessions', $form, $request->paymentPublicId);

        return new CheckoutSession(
            (string) $session['url'],
            (string) $session['id'],
            isset($session['expires_at']) ? CarbonImmutable::createFromTimestamp((int) $session['expires_at']) : null,
        );
    }

    public function retrievePayment(string $providerReference): PaymentSnapshot
    {
        if (str_starts_with($providerReference, 'cs_')) {
            $session = $this->get('/checkout/sessions/'.$providerReference, ['expand' => ['payment_intent', 'payment_intent.latest_charge']]);

            return $this->snapshotFromSession($session);
        }

        $intent = $this->get('/payment_intents/'.$providerReference, ['expand' => ['latest_charge']]);

        return $this->snapshotFromIntent($intent, null);
    }

    public function chargeStoredMethod(ChargeRequest $request): PaymentSnapshot
    {
        $form = [
            'amount' => $this->money->toMinorUnits($request->amount, $request->currency),
            'currency' => strtolower($request->currency),
            'customer' => $request->customerReference,
            'payment_method' => $request->methodReference,
            'off_session' => 'true',
            'confirm' => 'true',
            'description' => $request->description,
            'metadata' => $request->metadata + ['payment_public_id' => $request->paymentPublicId],
        ];

        $response = $this->send('/payment_intents', $form, $request->paymentPublicId, [402]);

        if ($response->status() !== 402) {
            return $this->snapshotFromIntent($response->json() ?? [], null);
        }

        return $this->declinedSnapshot($response, $request);
    }

    public function createMethodSetup(SetupRequest $request): CheckoutSession
    {
        $form = [
            'mode' => 'setup',
            'currency' => strtolower((string) ($request->metadata['currency'] ?? $this->defaultCurrency())),
            'success_url' => $request->returnUrl,
            'cancel_url' => $request->cancelUrl,
            'locale' => $this->locale($request->locale),
            'metadata' => $request->metadata,
            'setup_intent_data' => ['metadata' => $request->metadata],
        ];

        if ($request->customerReference !== null) {
            $form['customer'] = $request->customerReference;
        } else {
            $form['customer_email'] = $request->customerEmail;
        }

        $session = $this->post('/checkout/sessions', $form, 'setup-'.bin2hex(random_bytes(8)));

        return new CheckoutSession((string) $session['url'], (string) $session['id']);
    }

    /** Para birimi belirtilmemiş kart ekleme oturumunun yedeği: bu sağlayıcıya yönlendirilen ilk para birimi (`billing.gateway_routes`). */
    private function defaultCurrency(): string
    {
        return (string) Arr::first((array) config('billing.gateway_routes.'.$this->key()->value));
    }

    public function retrieveMethodSetup(string $providerSessionReference): MethodSnapshot
    {
        $session = $this->get('/checkout/sessions/'.$providerSessionReference, ['expand' => ['setup_intent.payment_method']]);
        $intent = (array) ($session['setup_intent'] ?? []);
        $method = $intent['payment_method'] ?? null;

        if (($intent['status'] ?? null) !== 'succeeded' || ! is_array($method) || ! isset($method['id'])) {
            throw new GatewayRejected('Stripe kart ekleme oturumu tamamlanmamış.');
        }

        $card = (array) ($method['card'] ?? []);
        $customer = $session['customer'] ?? $method['customer'] ?? null;

        return new MethodSnapshot(
            (string) $method['id'],
            is_string($customer) ? $customer : null,
            isset($card['brand']) ? (string) $card['brand'] : null,
            isset($card['last4']) ? (string) $card['last4'] : null,
            isset($card['exp_month']) ? (int) $card['exp_month'] : null,
            isset($card['exp_year']) ? (int) $card['exp_year'] : null,
        );
    }

    public function refund(RefundRequest $request): RefundSnapshot
    {
        $form = [
            'payment_intent' => $request->providerPaymentReference,
            'amount' => $this->money->toMinorUnits($request->amount, $request->currency),
            'metadata' => ['refund_public_id' => $request->refundPublicId],
        ];

        if ($request->reason !== null) {
            $form['reason'] = $request->reason;
        }

        $refund = $this->post('/refunds', $form, $request->refundPublicId);

        return $this->refundSnapshot($refund);
    }

    public function cancelCheckout(string $providerSessionReference): void
    {
        // Süresi zaten dolmuş/tamamlanmış oturum 400 döner; sonuç aynı olduğundan hata sayılmaz.
        $this->send('/checkout/sessions/'.$providerSessionReference.'/expire', [], 'expire-'.$providerSessionReference, [400]);
    }

    /**
     * @param  Request  $request
     */
    public function verifyWebhook(object $request): VerifiedWebhook
    {
        $body = $this->rawBody($request);
        $this->assertSignature($body, $this->headerValue($request, 'Stripe-Signature'));

        $event = json_decode($body, true);

        if (! is_array($event) || ! isset($event['id'], $event['type']) || ! is_array($event['data']['object'] ?? null)) {
            throw new InvalidWebhookSignature('Webhook gövdesi çözümlenemedi.');
        }

        return $this->normalize($event);
    }

    /** `t=<zaman>,v1=<imza>[,v1=...]` başlığını, tolerans penceresini ve (dönüşüm için virgüllü) gizli anahtarları doğrular. */
    private function assertSignature(string $body, ?string $header): void
    {
        $secrets = array_values(array_filter(array_map('trim', explode(',', (string) config('billing.gateways.stripe.webhook_secret')))));

        if ($header === null || $secrets === []) {
            throw new InvalidWebhookSignature('Webhook imzası yok.');
        }

        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $header) as $part) {
            [$name, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($name === 't') {
                $timestamp = $value;
            } elseif ($name === 'v1') {
                $signatures[] = $value;
            }
        }

        if ($timestamp === null || ! ctype_digit($timestamp) || $signatures === []) {
            throw new InvalidWebhookSignature('Webhook imza başlığı geçersiz.');
        }

        if (abs(time() - (int) $timestamp) > (int) config('billing.webhook.tolerance_seconds')) {
            throw new InvalidWebhookSignature('Webhook zaman damgası tolerans penceresi dışında.');
        }

        foreach ($secrets as $secret) {
            $expected = hash_hmac('sha256', $timestamp.'.'.$body, $secret);

            foreach ($signatures as $signature) {
                if (hash_equals($expected, $signature)) {
                    return;
                }
            }
        }

        throw new InvalidWebhookSignature('Webhook imzası eşleşmedi.');
    }

    /**
     * Sağlayıcı olayını sağlayıcıdan bağımsız biçime çevirir. Yük, olayın tamamı değil yalnız hassas olmayan alanları taşır.
     *
     * @param  array<string, mixed>  $event
     */
    private function normalize(array $event): VerifiedWebhook
    {
        $type = (string) $event['type'];
        $object = $event['data']['object'];
        $metadata = (array) ($object['metadata'] ?? []);
        $payload = ['type' => $type];

        $paymentRef = null;
        $sessionRef = null;
        $publicId = isset($metadata['payment_public_id']) ? (string) $metadata['payment_public_id'] : null;

        if (str_starts_with($type, 'checkout.session.')) {
            $sessionRef = (string) $object['id'];
            $paymentRef = isset($object['payment_intent']) && is_string($object['payment_intent']) ? $object['payment_intent'] : null;
            $publicId = isset($object['client_reference_id']) ? (string) $object['client_reference_id'] : $publicId;

            if (($object['mode'] ?? null) === 'setup') {
                // Kart ekleme oturumu: yöntemin kime/hangi aboneliğe ait olduğunu istek anında yazılan üst veri söyler.
                $payload['setup'] = array_filter([
                    'customer_public_id' => $metadata['customer_public_id'] ?? null,
                    'subscription_public_id' => $metadata['subscription_public_id'] ?? null,
                ]);
            }
        } elseif (str_starts_with($type, 'payment_intent.')) {
            $paymentRef = (string) $object['id'];
        } elseif (str_starts_with($type, 'charge.dispute.')) {
            $paymentRef = isset($object['payment_intent']) ? (string) $object['payment_intent'] : null;
            $payload['dispute'] = $this->disputePayload($object);
        } elseif (in_array($type, ['refund.created', 'refund.updated'], true)) {
            $paymentRef = isset($object['payment_intent']) ? (string) $object['payment_intent'] : null;
            $payload['refund'] = $this->refundPayload($object);
        } elseif (str_starts_with($type, 'payment_method.')) {
            $payload['method'] = $this->methodPayload($object);
        }

        return new VerifiedWebhook(
            GatewayKey::Stripe,
            (string) $event['id'],
            $type,
            $this->eventType($type, $object),
            $paymentRef,
            $sessionRef,
            $publicId,
            isset($event['created']) ? CarbonImmutable::createFromTimestamp((int) $event['created']) : null,
            $payload,
        );
    }

    /** @param  array<string, mixed>  $object */
    private function eventType(string $type, array $object): ?GatewayEventType
    {
        if ($type === 'checkout.session.completed') {
            return ($object['mode'] ?? null) === 'setup'
                ? GatewayEventType::PaymentMethodUpdated
                : (($object['payment_status'] ?? null) === 'paid' ? GatewayEventType::PaymentSucceeded : null);
        }

        if (in_array($type, ['refund.created', 'refund.updated'], true)) {
            return match ($object['status'] ?? null) {
                'succeeded' => GatewayEventType::RefundSucceeded,
                'failed', 'canceled' => GatewayEventType::RefundFailed,
                default => null,
            };
        }

        return self::EVENT_MAP[$type] ?? null;
    }

    /**
     * @param  array<string, mixed>  $dispute
     * @return array<string, mixed>
     */
    private function disputePayload(array $dispute): array
    {
        $currency = strtoupper((string) ($dispute['currency'] ?? ''));

        return [
            'ref' => (string) $dispute['id'],
            'status' => (string) ($dispute['status'] ?? ''),
            'reason' => isset($dispute['reason']) ? (string) $dispute['reason'] : null,
            'amount' => $this->money->fromMinorUnits((string) ($dispute['amount'] ?? 0), $currency),
            'currency' => $currency,
            'evidence_due_at' => isset($dispute['evidence_details']['due_by']) ? CarbonImmutable::createFromTimestamp((int) $dispute['evidence_details']['due_by'])->toIso8601String() : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $refund
     * @return array<string, mixed>
     */
    private function refundPayload(array $refund): array
    {
        $currency = strtoupper((string) ($refund['currency'] ?? ''));

        return [
            'ref' => (string) $refund['id'],
            'status' => (string) ($refund['status'] ?? ''),
            'amount' => $this->money->fromMinorUnits((string) ($refund['amount'] ?? 0), $currency),
            'currency' => $currency,
            'public_id' => isset($refund['metadata']['refund_public_id']) ? (string) $refund['metadata']['refund_public_id'] : null,
        ];
    }

    /**
     * Kayıtlı yöntemin yalnız kart özeti (numara/CVV Stripe'tan zaten gelmez).
     *
     * @param  array<string, mixed>  $method
     * @return array<string, mixed>
     */
    private function methodPayload(array $method): array
    {
        $card = (array) ($method['card'] ?? []);

        return [
            'ref' => (string) ($method['id'] ?? ''),
            'customer_ref' => isset($method['customer']) && is_string($method['customer']) ? $method['customer'] : null,
            'brand' => isset($card['brand']) ? (string) $card['brand'] : null,
            'last4' => isset($card['last4']) ? (string) $card['last4'] : null,
            'exp_month' => isset($card['exp_month']) ? (int) $card['exp_month'] : null,
            'exp_year' => isset($card['exp_year']) ? (int) $card['exp_year'] : null,
        ];
    }

    /** @param  array<string, mixed>  $session */
    private function snapshotFromSession(array $session): PaymentSnapshot
    {
        $intent = $session['payment_intent'] ?? null;

        if (is_array($intent)) {
            return $this->snapshotFromIntent($intent, (string) $session['id']);
        }

        $currency = strtoupper((string) $session['currency']);
        $status = match (true) {
            ($session['payment_status'] ?? null) === 'paid' => PaymentStatus::Succeeded,
            ($session['status'] ?? null) === 'expired' => PaymentStatus::Cancelled,
            default => PaymentStatus::Created,
        };

        return new PaymentSnapshot(
            $status,
            $this->money->fromMinorUnits((string) $session['amount_total'], $currency),
            $currency,
            is_string($intent) ? $intent : null,
            (string) $session['id'],
        );
    }

    /** @param  array<string, mixed>  $intent */
    private function snapshotFromIntent(array $intent, ?string $sessionReference): PaymentSnapshot
    {
        $currency = strtoupper((string) $intent['currency']);
        $charge = is_array($intent['latest_charge'] ?? null) ? $intent['latest_charge'] : [];
        $card = (array) ($charge['payment_method_details']['card'] ?? []);
        $error = (array) ($intent['last_payment_error'] ?? []);
        $status = $this->intentStatus((string) $intent['status'], $error !== []);
        $reusable = ($intent['setup_future_usage'] ?? null) === 'off_session' && is_string($intent['payment_method'] ?? null);
        $failure = $status === PaymentStatus::Failed
            ? FailureCode::normalize((string) ($error['decline_code'] ?? $error['code'] ?? ''))
            : null;

        return new PaymentSnapshot(
            $status,
            $this->money->fromMinorUnits((string) $intent['amount'], $currency),
            $currency,
            (string) $intent['id'],
            $sessionReference,
            isset($card['brand']) ? (string) $card['brand'] : null,
            isset($card['last4']) ? (string) $card['last4'] : null,
            isset($card['three_d_secure']) ? true : ($card === [] ? null : false),
            $failure,
            $status === PaymentStatus::Failed ? SafeText::clean((string) ($error['message'] ?? '')) : null,
            $reusable ? (string) $intent['payment_method'] : null,
            null,
            $status === PaymentStatus::Succeeded ? CarbonImmutable::createFromTimestamp((int) ($charge['created'] ?? $intent['created'] ?? time())) : null,
            $reusable && is_string($intent['customer'] ?? null) ? $intent['customer'] : null,
            isset($card['exp_month']) ? (int) $card['exp_month'] : null,
            isset($card['exp_year']) ? (int) $card['exp_year'] : null,
        );
    }

    private function intentStatus(string $status, bool $hasError): PaymentStatus
    {
        return match ($status) {
            'succeeded' => PaymentStatus::Succeeded,
            'processing' => PaymentStatus::Processing,
            'requires_action', 'requires_confirmation' => PaymentStatus::RequiresAction,
            'canceled' => PaymentStatus::Cancelled,
            default => $hasError ? PaymentStatus::Failed : PaymentStatus::Created,
        };
    }

    /** 402 yanıtı: kart reddi ya da ek doğrulama gerekliliği. Ret, sürücü hatası değil ödeme sonucudur. */
    private function declinedSnapshot(Response $response, ChargeRequest $request): PaymentSnapshot
    {
        $error = (array) ($response->json('error') ?? []);
        $intent = (array) ($error['payment_intent'] ?? []);
        $code = FailureCode::normalize((string) ($error['decline_code'] ?? $error['code'] ?? ''));

        return new PaymentSnapshot(
            $code === FailureCode::AUTHENTICATION_REQUIRED ? PaymentStatus::RequiresAction : PaymentStatus::Failed,
            $request->amount,
            strtoupper($request->currency),
            isset($intent['id']) ? (string) $intent['id'] : null,
            null,
            null,
            null,
            null,
            $code,
            SafeText::clean((string) ($error['message'] ?? '')),
        );
    }

    /** @param  array<string, mixed>  $refund */
    private function refundSnapshot(array $refund): RefundSnapshot
    {
        $currency = strtoupper((string) $refund['currency']);

        return new RefundSnapshot(
            (string) $refund['id'],
            match ($refund['status'] ?? null) {
                'succeeded' => RefundStatus::Succeeded,
                'failed', 'canceled' => RefundStatus::Failed,
                default => RefundStatus::Pending,
            },
            $this->money->fromMinorUnits((string) $refund['amount'], $currency),
            $currency,
            isset($refund['failure_reason']) ? (string) $refund['failure_reason'] : null,
        );
    }

    /**
     * @param  list<int>  $tolerated
     * @param  array<string, mixed>  $form
     */
    private function send(string $path, array $form, string $idempotencyKey, array $tolerated = []): Response
    {
        return $this->call(
            fn (): Response => $this->client()
                ->withHeaders(['Idempotency-Key' => $idempotencyKey])
                ->retry(2, 250, throw: false)
                ->asForm()
                ->post($path, $form),
            $tolerated,
        );
    }

    /**
     * @param  array<string, mixed>  $form
     * @return array<string, mixed>
     */
    private function post(string $path, array $form, string $idempotencyKey): array
    {
        return (array) $this->send($path, $form, $idempotencyKey)->json();
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private function get(string $path, array $query = []): array
    {
        return (array) $this->call(fn (): Response => $this->client()->retry(2, 250, throw: false)->get($path, $query))->json();
    }

    private function client(): PendingRequest
    {
        $secret = (string) config('billing.gateways.stripe.secret_key');

        if ($secret === '') {
            throw new GatewayUnavailable('Stripe anahtarı yapılandırılmamış.');
        }

        return Http::baseUrl((string) config('billing.gateways.stripe.base_url'))
            ->withToken($secret)
            ->acceptJson()
            ->timeout((int) config('billing.gateways.http_timeout_seconds'));
    }

    protected function providerError(Response $response): string
    {
        return SafeText::clean((string) ($response->json('error.message') ?? $response->json('error.code') ?? ''), 160) ?? 'bilinmeyen hata';
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function lineItems(CheckoutRequest $request, string $currency): array
    {
        $items = $request->items;
        $sum = $this->money->sum(array_map(fn ($item): string => $item->amount, $items));

        // Kalem toplamı tutarla uyuşmazsa (yuvarlama/kupon) tek satır toplamla gösterilir; tahsil edilen tutar her zaman `amount`'tur.
        if ($items === [] || $this->money->compare($sum, $request->amount) !== 0) {
            $description = $items[0]->description ?? __('billing_gateways.checkout.fallback_item', [], $request->locale);
            $items = [new CheckoutItem($description, $request->amount)];
        }

        return array_map(fn ($item): array => [
            'quantity' => 1,
            'price_data' => [
                'currency' => $currency,
                'unit_amount' => $this->money->toMinorUnits($item->amount, $request->currency),
                'product_data' => ['name' => $item->description],
            ],
        ], $items);
    }

    /** Stripe'ın desteklediği arayüz diline eşler; bilinmeyen dil sağlayıcıya bırakılır (`auto`). */
    private function locale(string $locale): string
    {
        $language = strtolower(substr($locale, 0, 2));

        return in_array($language, Locales::codes(), true) ? $language : 'auto';
    }
}
