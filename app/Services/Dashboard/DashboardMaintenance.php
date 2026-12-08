<?php

namespace App\Services\Dashboard;

use App\Models\Dashboard\SearchRecentItem;
use App\Support\Dashboard\Security\SecurityAlertSnoozer;

/** Kontrol Paneli ve arama tablolarının saklama kuralları: süresi dolan erteleme ve eski "son kayıt" satırları silinir. */
final class DashboardMaintenance
{
    /** "Son kayıtlar" bu günden eski olamaz. */
    public const RECENT_ITEM_RETENTION_DAYS = 180;

    public function __construct(private readonly SecurityAlertSnoozer $snoozer) {}

    /** @return array{dismissals: int, recent_items: int} Silinen satır sayıları. */
    public function prune(): array
    {
        return [
            'dismissals' => $this->snoozer->prune(),
            'recent_items' => SearchRecentItem::query()->where('visited_at', '<', now()->subDays(self::RECENT_ITEM_RETENTION_DAYS))->delete(),
        ];
    }
}
