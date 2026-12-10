<?php

namespace App\Services\Billing\Checkout;

use App\Models\Billing\Order;
use App\Support\Ops\ConfiguredUrl;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\URL;

/**
 * Ödeme akışının imzalı bağlantıları ve sipariş erişim belirteci.
 *
 * Dönüş/iptal sayfaları iki katmanla korunur: URL imzası (süreli) ve siparişe özel erişim belirteci. Belirteç
 * uygulama anahtarından türetilir (aynı sipariş için her zaman aynı); veritabanında yalnız SHA-256 özeti tutulur ve
 * ilk `token()` çağrısında yazılır. Özet silinirse bir sonraki çağrıda aynı belirteçten yeniden yazılır: bağlantı iptali bu
 * alanla YAPILAMAZ (iptal gerekirse ayrı bir iptal işareti gerekir; bugün böyle bir akış yoktur).
 */
final class CheckoutLinks
{
    /** Dönüş/iptal bağlantılarının geçerlilik süresi (saat): sağlayıcı sayfasında geçen süreyi aşar. */
    private const RETURN_LINK_HOURS = 48;

    /** `expires_at` olmayan siparişlerin ödeme bağlantısı süresi (gün). */
    private const PAY_LINK_DEFAULT_DAYS = 7;

    /** Siparişin erişim belirteci; ilk kullanımda özeti kaydedilir. */
    public function token(Order $order): string
    {
        $token = hash_hmac('sha256', 'billing-order-access|'.$order->public_id, (string) config('app.key'));

        if ($order->access_token_hash === null) {
            $order->forceFill(['access_token_hash' => hash('sha256', $token)])->save();
        }

        return $token;
    }

    /** Belirteç siparişe aittir ve özeti kayıtlıdır (özeti henüz yazılmamış sipariş için erişim reddedilir). */
    public function accepts(Order $order, ?string $token): bool
    {
        if ($token === null || $order->access_token_hash === null) {
            return false;
        }

        $expected = hash_hmac('sha256', 'billing-order-access|'.$order->public_id, (string) config('app.key'));

        return hash_equals($expected, $token) && hash_equals($order->access_token_hash, hash('sha256', $token));
    }

    public function returnUrl(Order $order): string
    {
        return URL::temporarySignedRoute('billing.checkout.return', now()->addHours(self::RETURN_LINK_HOURS), [
            'order' => $order->public_id,
            'token' => $this->token($order),
        ]);
    }

    public function cancelUrl(Order $order): string
    {
        return URL::temporarySignedRoute('billing.checkout.cancelled', now()->addHours(self::RETURN_LINK_HOURS), [
            'order' => $order->public_id,
            'token' => $this->token($order),
        ]);
    }

    /** E-postayla gönderilen tahsilat bağlantısı: sipariş süresi dolana dek geçerlidir. */
    public function payUrl(Order $order, ?CarbonInterface $expiresAt = null): string
    {
        return ConfiguredUrl::make(fn (): string => URL::temporarySignedRoute(
            'billing.pay',
            $expiresAt ?? $order->expires_at ?? now()->addDays(self::PAY_LINK_DEFAULT_DAYS),
            ['order' => $order->public_id],
        ));
    }
}
