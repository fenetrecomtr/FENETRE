<?php

namespace App\Services\Billing\Gateways\Processing;

use App\Models\Billing\Order;
use App\Models\Billing\Payment;

/**
 * Ödeme ve sipariş satırlarını TEK kilit sırasıyla kilitler: önce sipariş, sonra ödeme.
 *
 * `FulfillmentService` da siparişi kilitleyip aynı işlemde ödeme satırını günceller; ödeme akışları ters
 * (ödeme -> sipariş) sırayla kilitlerse iki eşzamanlı işlem döngüsel bekleyip deadlock (1213) üretir.
 * Ödeme kilitleyen her işlem bu sınıfı kullanır; çağrı açık bir veritabanı işlemi içinde yapılmalıdır.
 */
final class PaymentLock
{
    /**
     * Siparişi, ardından ödemeyi kilitler ve ikisinin de güncel halini döndürür.
     *
     * @return array{0: Payment, 1: Order}
     */
    public static function acquire(Payment $payment): array
    {
        // `order_id` değişmez; kilitsiz okuma güvenlidir ve siparişi önce kilitlemeye imkân verir.
        $orderId = (int) Payment::query()->whereKey($payment->id)->value('order_id');
        $order = Order::query()->lockForUpdate()->findOrFail($orderId);
        $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);

        return [$locked, $order];
    }
}
