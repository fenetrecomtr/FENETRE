<?php

namespace App\Services\Billing\Gateways;

use App\Contracts\Billing\MoneyCalculator;
use App\Contracts\Billing\PaymentGateway;
use App\Enums\Billing\GatewayEventType;
use App\Enums\Billing\GatewayKey;
use App\Enums\Billing\PaymentStatus;
use App\Enums\Billing\RefundStatus;
use App\Services\Billing\Gateways\Concerns\CallsProvider;
use App\Services\Billing\Gateways\Data\BuyerDetails;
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
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Locale;

/**
 * iyzico sürücüsü (TRY): barındırılan Checkout Form sayfası (`paymentPageUrl` yönlendirmesi; gömülü script KULLANILMAZ),
 * kayıtlı kartla çekim ve iade. İstekler `IYZWSv2` HMAC imzalıdır. Resmî SDK kullanılmaz.
 *
 * Doğrulanması sağlayıcı dokümanından beklenenler (plan R2): webhook imza alan sırası, kayıtlı kartla 3D Secure'süz çekim
 * kuralları ve v2 iade ucu. Bu noktalar tek yerde (aşağıdaki sabitler/yöntemler) toplanmıştır; sözleşme testi
 * `Http::fake` ile bu varsayımları sabitler.
 */
final class IyzicoGateway implements PaymentGateway
{
    use CallsProvider;

    private const INITIALIZE_PATH = '/payment/iyzipos/checkoutform/initialize/auth/ecom';

    private const RETRIEVE_PATH = '/payment/iyzipos/checkoutform/auth/ecom/detail';

    private const PAYMENT_DETAIL_PATH = '/payment/detail';

    private const CHARGE_PATH = '/payment/auth';

    private const REFUND_PATH = '/v2/payment/refund';

    public function __construct(private readonly MoneyCalculator $money) {}

    public function key(): GatewayKey
    {
        return GatewayKey::Iyzico;
    }

    public function supports(string $currency): bool
    {
        return in_array(strtoupper($currency), (array) config('billing.gateway_routes.iyzico', []), true);
    }

    public function createCheckout(CheckoutRequest $request): CheckoutSession
    {
        $body = $this->basketPayload($request->amount, $request->currency, $request->paymentPublicId, $request->items, $request->metadata, $request->customerEmail, $request->buyer)
            + [
                'locale' => $this->locale($request->locale),
                'callbackUrl' => $request->returnUrl,
                'enabledInstallments' => [1],
            ];

        // Kart saklama: mevcut kart kullanıcısı verilirse yeni kart aynı kayıt altında saklanır; yoksa iyzico ilk kayıtta üretir.
        if ($request->saveMethod && $request->customerReference !== null) {
            $body['cardUserKey'] = $request->customerReference;
        }

        $response = $this->post(self::INITIALIZE_PATH, $body);

        if (($response['status'] ?? null) !== 'success' || empty($response['paymentPageUrl']) || empty($response['token'])) {
            throw new GatewayRejected('iyzico ödeme sayfası açılamadı: '.$this->errorText($response));
        }

        $expires = isset($response['tokenExpireTime']) ? CarbonImmutable::now()->addSeconds((int) $response['tokenExpireTime']) : null;

        return new CheckoutSession((string) $response['paymentPageUrl'], (string) $response['token'], $expires);
    }

    public function retrievePayment(string $providerReference): PaymentSnapshot
    {
        // Yalnız rakamlardan oluşan referans ödeme numarasıdır; aksi halde Checkout Form belirtecidir.
        $detail = ctype_digit($providerReference)
            ? $this->post(self::PAYMENT_DETAIL_PATH, ['locale' => 'tr', 'paymentId' => $providerReference])
            : $this->post(self::RETRIEVE_PATH, ['locale' => 'tr', 'token' => $providerReference]);

        return $this->snapshot($detail, ctype_digit($providerReference) ? null : $providerReference);
    }

    public function chargeStoredMethod(ChargeRequest $request): PaymentSnapshot
    {
        // iyzico `conversationId`'yi tekilleştirmez: zaman aşımından sonraki yeniden denemede aynı çekim iki kez
        // yapılmasın diye önce bu ödeme kimliğiyle sağlayıcıda tamamlanmış bir çekim var mı sorgulanır.
        $previous = $this->completedCharge($request);

        if ($previous !== null) {
            return $previous;
        }

        $metadata = $request->metadata;
        $body = $this->basketPayload($request->amount, $request->currency, $request->paymentPublicId, [], $metadata, $metadata['buyer_email'] ?? $request->buyer->email ?? 'noreply@example.invalid', $request->buyer)
            + [
                'locale' => 'tr',
                'installment' => 1,
                'paymentChannel' => 'WEB',
                'paymentCard' => ['cardUserKey' => $request->customerReference, 'cardToken' => $request->methodReference],
            ];

        $body['basketItems'] = [['id' => 'renewal', 'name' => $request->description, 'category1' => 'Software', 'itemType' => 'VIRTUAL', 'price' => $this->decimal($request->amount)]];

        $response = $this->post(self::CHARGE_PATH, $body);

        if (($response['status'] ?? null) === 'success') {
            return $this->snapshot($response, null, $request->paymentPublicId);
        }

        $group = strtoupper((string) ($response['errorGroup'] ?? ''));
        $code = match (true) {
            str_contains($group, 'THREEDS'), str_contains($group, '3D') => FailureCode::AUTHENTICATION_REQUIRED,
            str_contains($group, 'EXPIRED') => FailureCode::CARD_EXPIRED,
            str_contains($group, 'FUNDS') => FailureCode::INSUFFICIENT_FUNDS,
            str_contains($group, 'LOST'), str_contains($group, 'STOLEN') => FailureCode::LOST_CARD,
            default => FailureCode::CARD_DECLINED,
        };

        return new PaymentSnapshot(
            $code === FailureCode::AUTHENTICATION_REQUIRED ? PaymentStatus::RequiresAction : PaymentStatus::Failed,
            $request->amount,
            strtoupper($request->currency),
            null, null, null, null, null, $code,
            SafeText::clean((string) ($response['errorMessage'] ?? '')),
        );
    }

    /** Aynı `conversationId` ile başarıyla sonuçlanmış çekim varsa onun anlık görüntüsü; yoksa (kayıt bulunamadı) null. */
    private function completedCharge(ChargeRequest $request): ?PaymentSnapshot
    {
        try {
            $detail = $this->post(self::PAYMENT_DETAIL_PATH, ['locale' => 'tr', 'conversationId' => $request->paymentPublicId, 'paymentConversationId' => $request->paymentPublicId]);
        } catch (GatewayRejected) {
            return null;
        }

        if (($detail['status'] ?? null) !== 'success' || strtoupper((string) ($detail['paymentStatus'] ?? '')) !== 'SUCCESS') {
            return null;
        }

        return $this->snapshot($detail, null, $request->paymentPublicId);
    }

    public function createMethodSetup(SetupRequest $request): CheckoutSession
    {
        // iyzico'da kart ekleme ayrı bir barındırılan akış değildir: kart, ilk ödemede Checkout Form üzerinden saklanır.
        throw new GatewayRejected('iyzico ayrı kart ekleme oturumu sunmaz; kart ilk ödemede kaydedilir.');
    }

    public function retrieveMethodSetup(string $providerSessionReference): MethodSnapshot
    {
        throw new GatewayRejected('iyzico ayrı kart ekleme oturumu sunmaz; kart ilk ödemede kaydedilir.');
    }

    public function refund(RefundRequest $request): RefundSnapshot
    {
        $response = $this->post(self::REFUND_PATH, [
            'locale' => 'tr',
            'conversationId' => $request->refundPublicId,
            'paymentId' => $request->providerPaymentReference,
            'price' => $this->decimal($request->amount),
            'ip' => $this->serverIp(),
        ]);

        $succeeded = ($response['status'] ?? null) === 'success';

        return new RefundSnapshot(
            (string) ($response['hostReference'] ?? $request->providerPaymentReference.':'.$request->refundPublicId),
            $succeeded ? RefundStatus::Succeeded : RefundStatus::Failed,
            $request->amount,
            strtoupper($request->currency),
            $succeeded ? null : SafeText::clean((string) ($response['errorCode'] ?? 'refund_failed'), 60),
        );
    }

    public function cancelCheckout(string $providerSessionReference): void
    {
        // iyzico belirteci süre dolunca kendiliğinden geçersiz olur; iptal ucu yoktur.
    }

    /**
     * @param  Request  $request
     */
    public function verifyWebhook(object $request): VerifiedWebhook
    {
        $body = $this->rawBody($request);
        $signature = $this->headerValue($request, 'X-IYZ-SIGNATURE-V3') ?? $this->headerValue($request, 'X-IYZ-SIGNATURE');
        $event = json_decode($body, true);
        $secret = (string) config('billing.gateways.iyzico.secret_key');

        if ($signature === null || $secret === '' || ! is_array($event)) {
            throw new InvalidWebhookSignature('Webhook imzası yok veya gövde geçersiz.');
        }

        $type = (string) ($event['iyziEventType'] ?? '');
        $paymentId = (string) ($event['paymentId'] ?? '');
        $conversation = (string) ($event['paymentConversationId'] ?? '');
        $status = (string) ($event['status'] ?? '');
        $token = (string) ($event['token'] ?? '');

        // Checkout Form olaylarında belirteç de imzaya girer.
        $message = $secret.$type.$paymentId.($token !== '' ? $token : '').$conversation.$status;

        if (! hash_equals(hash_hmac('sha256', $message, $secret), strtolower($signature))) {
            throw new InvalidWebhookSignature('Webhook imzası eşleşmedi.');
        }

        // Tekrar penceresi: imzalı ama çok eski olay reddedilir (iyzico yeniden denemeleri için geniş tolerans; karar zaten sağlayıcıdan okunur).
        if (isset($event['iyziEventTime']) && abs(time() - intdiv((int) $event['iyziEventTime'], 1000)) > (int) config('billing.webhook.iyzico_tolerance_seconds')) {
            throw new InvalidWebhookSignature('Webhook zaman damgası tolerans penceresi dışında.');
        }

        $eventId = (string) ($event['iyziReferenceCode'] ?? hash('sha256', implode('|', [$type, $paymentId, $status, $event['iyziEventTime'] ?? ''])));

        return new VerifiedWebhook(
            GatewayKey::Iyzico,
            $eventId,
            $type,
            match (strtoupper($status)) {
                'SUCCESS' => GatewayEventType::PaymentSucceeded,
                'FAILURE' => GatewayEventType::PaymentFailed,
                default => null,
            },
            $paymentId !== '' ? $paymentId : null,
            $token !== '' ? $token : null,
            $conversation !== '' ? $conversation : null,
            isset($event['iyziEventTime']) ? CarbonImmutable::createFromTimestamp(intdiv((int) $event['iyziEventTime'], 1000)) : null,
            ['type' => $type, 'status' => $status],
        );
    }

    /**
     * Checkout Form / doğrudan ödeme yanıtını ödeme durumuna çevirir.
     *
     * @param  array<string, mixed>  $detail
     */
    private function snapshot(array $detail, ?string $token, ?string $conversationId = null): PaymentSnapshot
    {
        $paymentStatus = strtoupper((string) ($detail['paymentStatus'] ?? ''));
        $ok = ($detail['status'] ?? null) === 'success';
        $status = match (true) {
            $ok && $paymentStatus === 'SUCCESS' => PaymentStatus::Succeeded,
            $ok && in_array($paymentStatus, ['INIT_THREEDS', 'INIT_BKM'], true) => PaymentStatus::RequiresAction,
            $ok && $paymentStatus === '' => PaymentStatus::Created,
            default => PaymentStatus::Failed,
        };

        $currency = strtoupper((string) ($detail['currency'] ?? 'TRY'));
        $amount = $this->money->round((string) ($detail['paidPrice'] ?? $detail['price'] ?? '0'), $currency);

        return new PaymentSnapshot(
            $status,
            $amount,
            $currency,
            isset($detail['paymentId']) ? (string) $detail['paymentId'] : null,
            $token,
            isset($detail['cardAssociation']) ? (string) $detail['cardAssociation'] : null,
            isset($detail['lastFourDigits']) ? (string) $detail['lastFourDigits'] : null,
            null,
            $status === PaymentStatus::Failed ? FailureCode::normalize((string) ($detail['errorCode'] ?? '')) : null,
            $status === PaymentStatus::Failed ? SafeText::clean((string) ($detail['errorMessage'] ?? '')) : null,
            isset($detail['cardToken']) ? (string) $detail['cardToken'] : null,
            null,
            $status === PaymentStatus::Succeeded ? CarbonImmutable::now() : null,
            isset($detail['cardUserKey']) ? (string) $detail['cardUserKey'] : null,
        );
    }

    /**
     * Ortak sepet/alıcı gövdesi. Alıcı alanları siparişin fatura anlık görüntüsünden (`BuyerDetails`) gelir. T.C. kimlik
     * numarası yoksa yapılandırılmış belgeli yedek değer (`fallback_identity_number`) gider: iyzico alanı zorunlu tutar,
     * yabancı alıcıda gerçek bir numara yoktur. Diğer eksik alanlar sağlayıcının kabul ettiği nötr değerle doldurulur.
     *
     * @param  list<CheckoutItem>  $items
     * @param  array<string, string>  $metadata
     * @return array<string, mixed>
     */
    private function basketPayload(string $amount, string $currency, string $publicId, array $items, array $metadata, string $email, ?BuyerDetails $buyer = null): array
    {
        $price = $this->decimal($amount);
        $address = $this->orNeutral($buyer?->address);
        $city = $this->orNeutral($buyer?->city);
        $country = $buyer !== null && $buyer->countryCode !== '' ? $this->countryName($buyer->countryCode) : 'N/A';
        $name = $this->orNeutral($buyer?->name, 'Customer');
        $surname = $this->orNeutral($buyer?->surname, 'Customer');
        $contact = ['contactName' => $name.' '.$surname, 'city' => $city, 'country' => $country, 'address' => $address];

        $basket = array_map(fn ($item, int $index): array => [
            'id' => 'item-'.($index + 1),
            'name' => $item->description,
            'category1' => 'Software',
            'itemType' => 'VIRTUAL',
            'price' => $this->decimal($item->amount),
        ], $items, array_keys($items));

        // Sağlayıcı sepet toplamının ödeme tutarına eşit olmasını ister.
        if ($basket === [] || $this->money->compare($this->money->sum(array_map(fn ($item): string => $item->amount, $items)), $amount) !== 0) {
            $basket = [['id' => 'order', 'name' => $items[0]->description ?? 'Order', 'category1' => 'Software', 'itemType' => 'VIRTUAL', 'price' => $price]];
        }

        return [
            'conversationId' => $publicId,
            'price' => $price,
            'paidPrice' => $price,
            'currency' => strtoupper($currency),
            'basketId' => (string) ($metadata['order_public_id'] ?? $publicId),
            'paymentGroup' => 'PRODUCT',
            'buyer' => [
                'id' => $buyer->id ?? $publicId,
                'name' => $name,
                'surname' => $surname,
                'identityNumber' => $buyer->identityNumber ?? (string) config('billing.gateways.iyzico.fallback_identity_number'),
                'email' => $email,
                'gsmNumber' => $buyer->phone ?? '',
                'registrationAddress' => $address,
                'ip' => $buyer->ip ?? $this->serverIp(),
                'city' => $city,
                'country' => $country,
                'zipCode' => $buyer->postalCode ?? '',
            ],
            'shippingAddress' => $contact,
            'billingAddress' => $contact,
            'basketItems' => $basket,
        ];
    }

    private function orNeutral(?string $value, string $neutral = 'N/A'): string
    {
        return $value !== null && trim($value) !== '' ? trim($value) : $neutral;
    }

    /** ISO ülke kodundan İngilizce ülke adı (iyzico serbest metin ister); çözülemezse kodun kendisi. */
    private function countryName(string $code): string
    {
        $name = Locale::getDisplayRegion('-'.strtoupper($code), 'en');

        return $name === false || $name === '' || $name === strtoupper($code) ? strtoupper($code) : $name;
    }

    /** İade ve istek bağlamı olmayan çağrılar için sunucunun sağlayıcıya tanıtılan çıkış IP'si (yapılandırma). */
    private function serverIp(): string
    {
        $configured = config('billing.gateways.iyzico.server_ip');

        return is_string($configured) && $configured !== '' ? $configured : (request()->ip() ?? '127.0.0.1');
    }

    /**
     * İmzalı JSON isteği gönderir (`IYZWSv2`: HMAC-SHA256(rastgele anahtar + yol + gövde)).
     *
     * @param  array<string, mixed>  $body
     * @return array<string, mixed>
     */
    private function post(string $path, array $body): array
    {
        $apiKey = (string) config('billing.gateways.iyzico.api_key');
        $secret = (string) config('billing.gateways.iyzico.secret_key');

        if ($apiKey === '' || $secret === '') {
            throw new GatewayUnavailable('iyzico anahtarları yapılandırılmamış.');
        }

        $json = (string) json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $random = (string) (int) (microtime(true) * 1000).bin2hex(random_bytes(4));
        $signature = hash_hmac('sha256', $random.$path.$json, $secret);
        $authorization = 'IYZWSv2 '.base64_encode('apiKey:'.$apiKey.'&randomKey:'.$random.'&signature:'.$signature);

        $response = $this->call(fn (): Response => Http::baseUrl((string) config('billing.gateways.iyzico.base_url'))
            ->withHeaders(['Authorization' => $authorization, 'x-iyzi-rnd' => $random])
            ->acceptJson()
            ->withBody($json, 'application/json')
            ->timeout((int) config('billing.gateways.http_timeout_seconds'))
            ->post($path));

        return (array) $response->json();
    }

    /** @param  array<string, mixed>  $response */
    private function errorText(array $response): string
    {
        return SafeText::clean((string) ($response['errorMessage'] ?? $response['errorCode'] ?? ''), 160) ?? 'bilinmeyen hata';
    }

    protected function providerError(Response $response): string
    {
        return $this->errorText((array) $response->json());
    }

    /** iyzico tutarı ondalık nokta ve sondaki sıfırsız metin ister (`1200.5`). */
    private function decimal(string $amount): string
    {
        $trimmed = rtrim(rtrim($amount, '0'), '.');

        return $trimmed === '' ? '0' : $trimmed;
    }

    private function locale(string $locale): string
    {
        return str_starts_with(strtolower($locale), 'tr') ? 'tr' : 'en';
    }
}
