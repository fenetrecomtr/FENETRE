<?php

namespace App\Services\Billing\Checkout;

use App\Models\Billing\Order;
use Illuminate\Contracts\Session\Session;

/**
 * Ödemeyi başlatan tarayıcının oturum işareti. Ödeme, dönüş ve tahsilat bağlantıları iletilebilir; oturumsuz fatura
 * indirme yalnız ödemeyi ödeme formundan ya da müşteri alanından başlatan tarayıcıya ve ödemeden kısa süre sonra verilir.
 * Müşteri alanına girmek her zaman hesapla giriş gerektirir. Tahsilat bağlantısından (`/pay`) başlatma işaret bırakmaz.
 */
final class PayerBrowser
{
    private const SESSION_KEY = 'billing.payer_orders';

    /** İşaretin ödeme anından sonra geçerli kaldığı süre (dakika). */
    private const WINDOW_MINUTES = 60;

    /** Oturumda tutulan en çok sipariş sayısı. */
    private const REMEMBERED = 10;

    public function remember(Session $session, Order $order): void
    {
        $orders = array_values(array_unique([...(array) $session->get(self::SESSION_KEY, []), $order->public_id]));

        $session->put(self::SESSION_KEY, array_slice($orders, -self::REMEMBERED));
    }

    /** Bu tarayıcı, siparişin faturasını oturumsuz indirebilir mi? */
    public function mayDownloadInvoice(Session $session, Order $order): bool
    {
        return in_array($order->public_id, (array) $session->get(self::SESSION_KEY, []), true)
            && $order->paid_at !== null
            && $order->paid_at->gt(now()->subMinutes(self::WINDOW_MINUTES));
    }
}
