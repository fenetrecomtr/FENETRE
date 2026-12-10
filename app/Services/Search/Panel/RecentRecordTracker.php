<?php

namespace App\Services\Search\Panel;

use App\Models\Dashboard\SearchRecentItem;
use App\Models\User;
use App\Services\Search\SearchEntityType;

/**
 * Kullanıcının son açtığı kayıtlar (palette "Son Kayıtlar"). Aynı kayıt tekrar açılınca satır güncellenir
 * (kopya olmaz); kullanıcı başına en çok `panel.search.recent_limit` satır tutulur. Kimlik olarak yalnız
 * `public_id` saklanır. Listeleme sırasında kaynak kayıt hâlâ görülebiliyorsa gösterilir: yetki kaybı sonrası gizlenir.
 */
final class RecentRecordTracker
{
    /** Palette gösterilen en çok son kayıt. */
    public const DISPLAY_LIMIT = 8;

    public function __construct(private readonly PanelSearch $search) {}

    /** Bir kaydın açıldığını kaydeder ve eski satırları budar. */
    public function touch(User $user, SearchEntityType $type, string $publicId, string $title, ?string $subtitle): void
    {
        SearchRecentItem::query()->updateOrCreate(
            ['user_id' => $user->getKey(), 'entity_type' => $type->value, 'entity_public_id' => $publicId],
            ['title' => mb_substr($title, 0, 255), 'subtitle' => $subtitle === null ? null : mb_substr($subtitle, 0, 255), 'visited_at' => now()],
        );

        $stale = SearchRecentItem::query()
            ->where('user_id', $user->getKey())
            ->orderByDesc('visited_at')->orderByDesc('id')
            ->skip((int) config('panel.search.recent_limit', 25))->take(PHP_INT_MAX)
            ->pluck('id');

        if ($stale->isNotEmpty()) {
            SearchRecentItem::query()->whereIn('id', $stale)->delete();
        }
    }

    /**
     * Kullanıcının hâlâ görebildiği son kayıtlar, en yeni önde.
     *
     * @return list<SearchHit>
     */
    public function recent(User $user): array
    {
        $items = SearchRecentItem::query()->where('user_id', $user->getKey())->orderByDesc('visited_at')->orderByDesc('id')->limit((int) config('panel.search.recent_limit', 25))->get();
        $urls = [];

        foreach ($items->groupBy(fn (SearchRecentItem $item): string => $item->entity_type->value) as $type => $group) {
            $urls[$type] = $this->search->visibleUrls($user, SearchEntityType::from($type), array_values($group->map(fn (SearchRecentItem $item): string => $item->entity_public_id)->all()));
        }

        return array_values($items
            ->filter(fn (SearchRecentItem $item): bool => isset($urls[$item->entity_type->value][$item->entity_public_id]))
            ->map(fn (SearchRecentItem $item): SearchHit => new SearchHit($item->entity_type, $item->entity_public_id, $item->title, $item->subtitle, $urls[$item->entity_type->value][$item->entity_public_id]))
            ->take(self::DISPLAY_LIMIT)
            ->all());
    }
}
