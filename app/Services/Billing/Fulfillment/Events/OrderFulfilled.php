<?php

namespace App\Services\Billing\Fulfillment\Events;

use App\Models\Billing\Order;

/** Sipariş karşılandı: lisans/yetki yazıldı, fatura kesildi. Dinleyiciler (ör. destek, panel) buna bağlanabilir. */
final readonly class OrderFulfilled
{
    public function __construct(public Order $order) {}
}
