<?php

namespace App\Services\Billing\Portal;

use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\OrderType;
use App\Enums\Billing\PaymentStatus;
use App\Enums\Billing\RefundStatus;
use App\Models\Billing\Order;
use App\Models\Billing\Payment;
use App\Models\Billing\Refund;
use App\Models\Customer;
use App\Services\Accounts\CustomerAreaUrls;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Lang;

/**
 * Geçmiş sekmesinin zaman çizelgesi: müşterinin siparişleri, ödemeleri, iadeleri ve plan değişiklikleri tek akışta, en yeni
 * önde. Her sorgu `customer_id` ile kapsamlıdır. İade nedeni ve ödeme sağlayıcısı ayrıntıları müşteriye gösterilmez.
 *
 * @phpstan-type TimelineEntry array{kind: string, title: string, description: string, at: CarbonInterface, status: string, icon: string}
 */
final class PortalTimeline
{
    /** Çizelgede gösterilmeyen sipariş durumları: sepet, süresi dolmuş ve başarısız denemeler gürültüdür. */
    private const HIDDEN_ORDER_STATUSES = [OrderStatus::Cart, OrderStatus::Expired, OrderStatus::Failed];

    /** Çizelgede gösterilen ödeme durumları: taslak ve işlenmekte olan denemeler hariç. */
    private const SHOWN_PAYMENT_STATUSES = [
        PaymentStatus::Succeeded, PaymentStatus::Failed, PaymentStatus::PartiallyRefunded, PaymentStatus::Refunded, PaymentStatus::Disputed,
    ];

    public function __construct(private readonly CustomerAreaUrls $area) {}

    /**
     * Akışın bir sayfası. Üç kaynağın her birinden, istenen sayfanın sonuna kadarki en yeni kayıtlar okunur; birleştirilip
     * sıralanınca sayfa dilimi kesindir.
     *
     * @return LengthAwarePaginator<int, array{kind: string, title: string, description: string, time: string|null, iso: string|null, status: string, icon: string}>
     */
    public function page(Customer $customer, mixed $requested): LengthAwarePaginator
    {
        $total = $this->orderQuery($customer)->count() + $this->paymentQuery($customer)->count() + $this->refundQuery($customer)->count();
        $page = PortalPages::clamp($requested, $total);
        $depth = PortalPages::offset($page) + PortalPages::PER_PAGE;
        $entries = [...$this->orders($customer, $depth), ...$this->payments($customer, $depth), ...$this->refunds($customer, $depth)];

        usort($entries, fn (array $a, array $b): int => [$b['at'], $b['kind']] <=> [$a['at'], $a['kind']]);

        $rows = array_map(
            fn (array $entry): array => [
                'kind' => $entry['kind'],
                'title' => $entry['title'],
                'description' => $entry['description'],
                'time' => PortalFormat::dateTime($entry['at']),
                'iso' => PortalFormat::iso($entry['at']),
                'status' => $entry['status'],
                'icon' => $entry['icon'],
            ],
            array_slice($entries, PortalPages::offset($page), PortalPages::PER_PAGE),
        );

        return PortalPages::paginate($rows, $total, $page, $this->area->url('history'));
    }

    /** @return Builder<Order> */
    private function orderQuery(Customer $customer): Builder
    {
        return Order::query()
            ->where('customer_id', $customer->id)
            ->whereNotNull('placed_at')
            ->whereNotIn('status', array_map(fn (OrderStatus $status): string => $status->value, self::HIDDEN_ORDER_STATUSES));
    }

    /** @return Builder<Payment> */
    private function paymentQuery(Customer $customer): Builder
    {
        return Payment::query()
            ->where('customer_id', $customer->id)
            ->whereIn('status', array_map(fn (PaymentStatus $status): string => $status->value, self::SHOWN_PAYMENT_STATUSES));
    }

    /** @return Builder<Refund> */
    private function refundQuery(Customer $customer): Builder
    {
        return Refund::query()->whereHas('payment', fn (Builder $query) => $query->where('customer_id', $customer->id));
    }

    /** @return list<TimelineEntry> */
    private function orders(Customer $customer, int $limit): array
    {
        return array_values($this->orderQuery($customer)
            ->orderByDesc('placed_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (Order $order): array => [
                'kind' => $order->type === OrderType::PlanChange ? 'plan_change' : 'order',
                'title' => $order->type->getLabel(),
                'description' => Lang::string('site_customer_area.history.order_line', [
                    'number' => (string) $order->number,
                    'amount' => PortalFormat::money($order->total, $order->currency->value),
                    'status' => $order->status->getLabel(),
                ]),
                'at' => $this->moment($order->placed_at, $order->created_at),
                'status' => $order->status->isPaidOrBeyond() ? 'complete' : 'default',
                'icon' => $order->type === OrderType::PlanChange ? 'arrows-right-left' : 'shopping-bag',
            ])
            ->all());
    }

    /** @return list<TimelineEntry> */
    private function payments(Customer $customer, int $limit): array
    {
        return array_values($this->paymentQuery($customer)
            ->orderByRaw('COALESCE(paid_at, created_at) DESC')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (Payment $payment): array => [
                'kind' => 'payment',
                'title' => Lang::string('site_customer_area.history.payment'),
                'description' => Lang::string('site_customer_area.history.payment_line', [
                    'amount' => PortalFormat::money($payment->amount, $payment->currency->value),
                    'status' => $payment->status->getLabel(),
                ]),
                'at' => $this->moment($payment->paid_at, $payment->created_at),
                'status' => $payment->status === PaymentStatus::Succeeded ? 'complete' : 'default',
                'icon' => $payment->status === PaymentStatus::Failed ? 'x-circle' : 'credit-card',
            ])
            ->all());
    }

    /** @return list<TimelineEntry> */
    private function refunds(Customer $customer, int $limit): array
    {
        return array_values($this->refundQuery($customer)
            ->orderByRaw('COALESCE(processed_at, created_at) DESC')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (Refund $refund): array => [
                'kind' => 'refund',
                'title' => Lang::string('site_customer_area.history.refund'),
                'description' => Lang::string('site_customer_area.history.refund_line', [
                    'amount' => PortalFormat::money($refund->amount, $refund->currency->value),
                    'status' => $refund->status->getLabel(),
                ]),
                'at' => $this->moment($refund->processed_at, $refund->created_at),
                'status' => $refund->status === RefundStatus::Succeeded ? 'complete' : 'default',
                'icon' => 'receipt-refund',
            ])
            ->all());
    }

    /** İşlem zamanı yoksa kayıt zamanı (bekleyen/başarısız kayıtlar). */
    private function moment(?CarbonInterface $happened, ?CarbonInterface $created): CarbonInterface
    {
        return $happened ?? $created ?? now();
    }
}
