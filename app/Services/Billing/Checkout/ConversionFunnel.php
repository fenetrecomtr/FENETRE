<?php

namespace App\Services\Billing\Checkout;

use App\Enums\Billing\OrderSource;
use App\Enums\Billing\OrderStatus;
use App\Models\Billing\Order;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Ödeme sayfası dönüşüm hunisi. Adımlar:
 *  - `quoted`: fiyat/özet gören benzersiz akış sayısı (etkinlik günlüğü; akış özeti ile tekilleştirilir),
 *  - `placed`: yerleştirilen sipariş sayısı (siparişler tablosu),
 *  - `paid`: ödemesi doğrulanan sipariş sayısı (siparişler tablosu).
 * Oranlar yüzdedir ve payda sıfırsa null döner. Para toplanmaz (para birimleri karışmaz).
 */
final class ConversionFunnel
{
    /** @var list<string> Ödemesi doğrulanmış sayılan sipariş durumları. */
    private const PAID = [
        OrderStatus::Paid->value,
        OrderStatus::Fulfilled->value,
        OrderStatus::Refunded->value,
        OrderStatus::PartiallyRefunded->value,
    ];

    /**
     * @return array{quoted: int, placed: int, paid: int, quote_to_order: ?string, order_to_paid: ?string, overall: ?string}
     */
    public function between(CarbonInterface $from, CarbonInterface $to): array
    {
        $quoted = (int) DB::table('activity_log')
            ->where('log_name', ConversionTracker::LOG)
            ->where('event', ConversionTracker::QUOTED)
            ->whereBetween('created_at', [$from, $to])
            ->selectRaw("COUNT(DISTINCT JSON_UNQUOTE(JSON_EXTRACT(properties, '$.flow'))) as total")
            ->value('total');

        $orders = Order::query()
            ->where('source', OrderSource::Checkout->value)
            ->whereNotNull('placed_at')
            ->whereBetween('placed_at', [$from, $to]);

        $placed = (clone $orders)->count();
        $paid = (clone $orders)->whereIn('status', self::PAID)->count();

        return [
            'quoted' => $quoted,
            'placed' => $placed,
            'paid' => $paid,
            'quote_to_order' => $this->rate($placed, $quoted),
            'order_to_paid' => $this->rate($paid, $placed),
            'overall' => $this->rate($paid, $quoted),
        ];
    }

    /** Yüzde (iki ondalık); tam sayı bölmesiyle hesaplanır, float kullanılmaz. */
    private function rate(int $part, int $whole): ?string
    {
        if ($whole === 0) {
            return null;
        }

        $hundredths = intdiv($part * 10000 + intdiv($whole, 2), $whole);

        return sprintf('%d.%02d', intdiv($hundredths, 100), $hundredths % 100);
    }
}
