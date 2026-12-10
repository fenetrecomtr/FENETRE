<?php

namespace App\Services\Billing\Checkout;

use App\Models\Billing\Order;
use Illuminate\Support\Facades\Cache;

/**
 * Dönüşüm hunisinin tarayıcı tarafındaki adımlarını etkinlik günlüğüne yazar (`billing_conversion` günlüğü).
 * Kişisel veri yazılmaz: yalnız tohumlanmış akış özeti, para birimi, dönem ve plan kodu. Sipariş ve ödeme adımları
 * zaten kendi tablolarında kayıtlıdır; huni raporu bu iki kaynağın birleşiminden türetilir.
 */
final class ConversionTracker
{
    public const LOG = 'billing_conversion';

    public const QUOTED = 'checkout_quoted';

    public const REJECTED = 'checkout_rejected';

    public const PLACED = 'checkout_placed';

    /** Fiyat/özet gösterildi. Aynı akış belirteci için yalnız bir kez yazılır (yeniden yükleme günlüğü şişirmez). */
    public function quoted(string $flowToken, CheckoutSelection $selection, string $planCode): void
    {
        if (! Cache::add('billing:conversion:quoted:'.hash('sha256', $flowToken), true, 172800)) {
            return;
        }

        $this->log(self::QUOTED, $flowToken, [
            'plan' => $planCode,
            'currency' => $selection->currency,
            'period' => $selection->period->value,
        ]);
    }

    /** Akış bir nedenle durdu (neden kodu çeviri anahtarıdır; serbest metin yazılmaz). */
    public function rejected(string $flowToken, string $reasonKey): void
    {
        $this->log(self::REJECTED, $flowToken, ['reason' => $reasonKey]);
    }

    /** Sipariş yerleştirildi, ödeme sağlayıcıya yönlendirilecek. */
    public function placed(string $flowToken, Order $order): void
    {
        $this->log(self::PLACED, $flowToken, ['currency' => $order->currency->value], $order);
    }

    /** @param  array<string, string>  $properties */
    private function log(string $event, string $flowToken, array $properties, ?Order $order = null): void
    {
        $logger = activity(self::LOG)->event($event)->withProperties(['flow' => substr(hash('sha256', $flowToken), 0, 16)] + $properties);

        if ($order !== null) {
            $logger->performedOn($order);
        }

        $logger->log($event);
    }
}
