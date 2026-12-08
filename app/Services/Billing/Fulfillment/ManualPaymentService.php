<?php

namespace App\Services\Billing\Fulfillment;

use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\PaymentKind;
use App\Enums\Billing\PaymentStatus;
use App\Models\Billing\Order;
use App\Models\Billing\Payment;
use App\Services\Billing\Gateways\Data\PaymentSnapshot;
use App\Services\Billing\Gateways\GatewayRouter;
use App\Services\Billing\Gateways\Processing\ApplyResult;
use App\Services\Billing\Gateways\Processing\PaymentProcessor;
use App\Services\Billing\Gateways\Processing\PaymentRecorder;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Havale/EFT ile alınan ödemenin yönetici onayı. Onay, kartlı ödemeyle AYNI hattan geçer (ödeme -> defter -> sipariş
 * `paid` -> karşılama), yalnız sağlayıcıya gitmez; dekont numarası `manual_reference` olarak saklanır. Tutar sipariş
 * toplamıdır (kısmi/fazla havale burada onaylanmaz). Yetki kontrolü çağıranın (politika/sudo) işidir.
 */
final class ManualPaymentService
{
    public function __construct(
        private readonly PaymentRecorder $recorder,
        private readonly PaymentProcessor $processor,
        private readonly GatewayRouter $gateways,
    ) {}

    /**
     * @return array{payment: Payment, result: ApplyResult}
     *
     * @throws RuntimeException Sipariş ödemeye uygun değilse ya da aynı dekont başka ödemede kullanılmışsa
     */
    public function approve(Order $order, string $reference, ?CarbonInterface $receivedAt = null): array
    {
        $reference = trim($reference);

        if ($reference === '') {
            throw new RuntimeException('Havale onayı için dekont/referans zorunludur.');
        }

        return DB::transaction(function () use ($order, $reference, $receivedAt): array {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! in_array($locked->status, [OrderStatus::Pending, OrderStatus::Failed], true)) {
                throw new RuntimeException('Yalnız bekleyen veya başarısız sipariş için havale onaylanabilir.');
            }

            $duplicate = Payment::query()->where('manual_reference', $reference)->where('status', PaymentStatus::Succeeded->value)->exists()
                || $locked->payments()->where('status', PaymentStatus::Succeeded->value)->exists();

            if ($duplicate) {
                throw new RuntimeException('Bu dekont ya da sipariş için ödeme zaten kayıtlı.');
            }

            $payment = $this->recorder->open($locked, PaymentKind::Manual, $this->gateways->keyForCurrency($locked->currency->value), null, $reference);
            $snapshot = new PaymentSnapshot(PaymentStatus::Succeeded, $locked->total, $locked->currency->value, paidAt: $receivedAt === null ? CarbonImmutable::now() : CarbonImmutable::instance($receivedAt));

            return ['payment' => $payment, 'result' => $this->processor->apply($payment, $snapshot)];
        });
    }
}
