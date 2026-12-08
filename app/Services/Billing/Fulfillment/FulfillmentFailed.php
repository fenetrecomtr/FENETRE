<?php

namespace App\Services\Billing\Fulfillment;

use RuntimeException;

/** Ödenmiş sipariş karşılanamadı (eksik kalem, lisans çakışması vb.). Para alındığı için sessiz kalmamalıdır. */
final class FulfillmentFailed extends RuntimeException {}
