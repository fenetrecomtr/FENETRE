<?php

namespace App\Services\Billing\Checkout;

use App\Models\Billing\Invoice;
use App\Models\Billing\Order;

/**
 * Dönüş sayfasının verisi. `delayed` sonucun beklenenden geç geldiğini (otomatik yenileme penceresi aşıldı) belirtir;
 * `licenseKey` yalnız ilk başarılı gösterimde dolar (sonraki görüntülemelerde null).
 */
final readonly class CheckoutOutcome
{
    public function __construct(
        public CheckoutState $state,
        public Order $order,
        public bool $retryable,
        public bool $delayed = false,
        public ?Invoice $invoice = null,
        public ?string $licenseKey = null,
    ) {}

    /** Sayfa kendini otomatik yenilemeli mi? (sonuç bekleniyor ve pencere aşılmadı) */
    public function shouldRefresh(): bool
    {
        return ! $this->delayed && in_array($this->state, [CheckoutState::Processing, CheckoutState::Activating], true);
    }
}
