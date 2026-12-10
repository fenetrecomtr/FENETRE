<?php

namespace App\Services\Billing\Orders;

use App\Enums\Billing\OrderStatus;
use App\Models\Billing\Order;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Sipariş durum geçişlerinin TEK yeri. İzinli geçişler:
 *  cart -> pending | cancelled
 *  pending -> paid | failed | expired | cancelled
 *  failed -> pending (aynı sipariş üzerinden yeniden ödeme) | paid | expired | cancelled
 *  paid -> fulfilled | refunded | partially_refunded
 *  fulfilled -> refunded | partially_refunded;  partially_refunded -> refunded
 * `expired`, `cancelled` ve `refunded` uçtur; süresi dolan/iptal sipariş geç gelen ödemeyle canlandırılmaz.
 */
final class OrderStateMachine
{
    /** @var array<string, list<OrderStatus>> */
    private const TRANSITIONS = [
        'cart' => [OrderStatus::Pending, OrderStatus::Cancelled],
        'pending' => [OrderStatus::Paid, OrderStatus::Failed, OrderStatus::Expired, OrderStatus::Cancelled],
        'failed' => [OrderStatus::Pending, OrderStatus::Paid, OrderStatus::Expired, OrderStatus::Cancelled],
        'paid' => [OrderStatus::Fulfilled, OrderStatus::Refunded, OrderStatus::PartiallyRefunded],
        'fulfilled' => [OrderStatus::Refunded, OrderStatus::PartiallyRefunded],
        'partially_refunded' => [OrderStatus::Refunded],
        'expired' => [],
        'cancelled' => [],
        'refunded' => [],
    ];

    public function can(OrderStatus $from, OrderStatus $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from->value], true);
    }

    /**
     * Siparişi yeni duruma geçirir ve durumun zaman damgasını yazar.
     *
     * @throws InvalidTransition
     */
    public function transition(Order $order, OrderStatus $to, ?CarbonInterface $at = null, ?string $reason = null): Order
    {
        // Geçiş satır kilidi altında, veritabanındaki güncel duruma göre denetlenir: eşzamanlı bir ödeme/iptal
        // belleğdeki bayat durumu ezemez (ödenmiş sipariş "expired" ile kapatılamaz).
        return DB::transaction(function () use ($order, $to, $at, $reason): Order {
            $current = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $order->forceFill(['status' => $current->status])->syncOriginalAttribute('status');

            if (! $this->can($order->status, $to)) {
                throw new InvalidTransition($order->status, $to);
            }

            $at ??= now();
            $attributes = ['status' => $to];

            match ($to) {
                OrderStatus::Paid => $attributes['paid_at'] = $at,
                OrderStatus::Fulfilled => $attributes['fulfilled_at'] = $at,
                OrderStatus::Cancelled => [$attributes['cancelled_at'], $attributes['cancel_reason']] = [$at, $reason],
                default => null,
            };

            $order->forceFill($attributes)->save();

            return $order;
        });
    }
}
