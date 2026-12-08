<?php

namespace App\Services\Billing\Gateways\Concerns;

use App\Services\Billing\Gateways\Exceptions\GatewayRejected;
use App\Services\Billing\Gateways\Exceptions\GatewayUnavailable;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;

/**
 * Sağlayıcı HTTP çağrılarının ortak hata sözleşmesi: iletişim kopması, zaman aşımı, 429 ve 5xx geçici
 * (`GatewayUnavailable`, yeniden denenebilir); diğer 4xx kalıcı ret (`GatewayRejected`). Yanıt gövdesi hata
 * iletisine yalnız sağlayıcının hata alanı olarak girer; istek gövdesi (kart/müşteri verisi) asla yazılmaz.
 */
trait CallsProvider
{
    /**
     * @param  Closure(): Response  $call
     * @param  list<int>  $tolerated  Çağıranın kendisinin işleyeceği 4xx durum kodları
     *
     * @throws GatewayUnavailable
     * @throws GatewayRejected
     */
    protected function call(Closure $call, array $tolerated = []): Response
    {
        try {
            $response = $call();
        } catch (ConnectionException $exception) {
            throw new GatewayUnavailable('Ödeme sağlayıcısına ulaşılamadı.', 0, $exception);
        }

        $status = $response->status();

        if ($response->successful() || in_array($status, $tolerated, true)) {
            return $response;
        }

        if ($status === 429 || $status >= 500) {
            throw new GatewayUnavailable(sprintf('Ödeme sağlayıcısı geçici hata verdi (HTTP %d).', $status));
        }

        throw new GatewayRejected(sprintf('Ödeme sağlayıcısı isteği reddetti (HTTP %d): %s', $status, $this->providerError($response)));
    }

    /** Sağlayıcının hata alanını kırpılmış, kart verisi içermeyen kısa metne çevirir. */
    abstract protected function providerError(Response $response): string;

    /** Webhook isteğinden ham gövdeyi ve başlığı okur (HTTP katmanı sınıfına bağımlı kalmadan). */
    protected function rawBody(object $request): string
    {
        return (string) $request->getContent();
    }

    protected function headerValue(object $request, string $name): ?string
    {
        $value = $request->header($name);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
