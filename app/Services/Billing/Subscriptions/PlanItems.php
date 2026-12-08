<?php

namespace App\Services\Billing\Subscriptions;

use App\Enums\Billing\ItemKind;
use App\Enums\Billing\ItemStatus;
use App\Models\Billing\SubscriptionItem;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Aboneliğin plan kalemlerini ZAMANA göre ayırır. Planlanan düşürmede iki kalem birlikte yaşar: bugün yürürlükte olan (dönem
 * sonunda kaldırılacak) ve dönem sonunda başlayacak olan. "Etkin durumdaki plan kalemi" demek bu yüzden yanlış kalemi seçer.
 */
final class PlanItems
{
    /**
     * Verilen anda yürürlükte olan plan kalemi. O anda başlamış kalem yoksa (dönem erken ilerletilmişse) kalan en eski kalem.
     *
     * @param  Collection<int, SubscriptionItem>  $items
     */
    public static function effective(Collection $items, CarbonInterface $at): ?SubscriptionItem
    {
        $plans = self::open($items);

        return $plans->first(fn (SubscriptionItem $item): bool => self::inEffect($item, $at)) ?? $plans->last();
    }

    /**
     * Henüz başlamamış (ileride yürürlüğe girecek) plan kalemleri, en yenisi başta.
     *
     * @param  Collection<int, SubscriptionItem>  $items
     * @return Collection<int, SubscriptionItem>
     */
    public static function pending(Collection $items, CarbonInterface $at): Collection
    {
        $effective = self::effective($items, $at)?->getKey();

        return self::open($items)
            ->filter(fn (SubscriptionItem $item): bool => $item->status === ItemStatus::Active && $item->added_at->gt($at) && $item->getKey() !== $effective)
            ->values();
    }

    /** Kalem verilen anda yürürlükte mi? (başlamış, kaldırılmamış ve planlı kaldırma anı gelmemiş) */
    public static function inEffect(SubscriptionItem $item, CarbonInterface $at): bool
    {
        return $item->status !== ItemStatus::Removed
            && $item->added_at->lte($at)
            && ! ($item->status === ItemStatus::ScheduledRemoval && CarbonImmutable::make($item->removal_at)?->lte($at) === true);
    }

    /**
     * @param  Collection<int, SubscriptionItem>  $items
     * @return Collection<int, SubscriptionItem> Kaldırılmamış plan kalemleri, en yeni başlayan başta.
     */
    private static function open(Collection $items): Collection
    {
        return $items
            ->filter(fn (SubscriptionItem $item): bool => $item->kind === ItemKind::Plan && $item->status !== ItemStatus::Removed)
            ->sortByDesc(fn (SubscriptionItem $item): array => [$item->added_at->getTimestamp(), $item->getKey()])
            ->values();
    }
}
