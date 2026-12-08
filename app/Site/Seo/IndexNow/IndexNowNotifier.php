<?php

namespace App\Site\Seo\IndexNow;

use App\Models\Cms\Page;
use App\Models\Cms\SeoMeta;
use App\Settings\SeoSettings;
use App\Site\Publishing\Events\ContentPublished;
use App\Site\Routing\SiteUrlGenerator;
use Illuminate\Support\Facades\Cache;

/**
 * Yayımlanan içeriğin adresini IndexNow kuyruğuna ekler. Aynı adres pencere (`seo.indexnow.window_seconds`)
 * içinde yalnız bir kez gönderilir; tek bir gecikmeli iş (`SubmitIndexNowUrls`) birikenleri toplu yollar.
 * Arama motorlarına kapalı site/sayfa (`noindex`) bildirilmez; kapalıyken hiçbir şey yazılmaz.
 */
final class IndexNowNotifier
{
    private const PENDING = 'seo:indexnow:pending';

    private const SCHEDULED = 'seo:indexnow:scheduled';

    public function __construct(
        private readonly SeoSettings $settings,
        private readonly SiteUrlGenerator $urls,
    ) {}

    public function handle(ContentPublished $event): void
    {
        if (! $this->settings->indexnow_enabled || blank($this->settings->indexnow_key) || $this->settings->noindex_site) {
            return;
        }

        if (($event->content instanceof Page && $event->content->kind->isUtility()) || (method_exists($event->content, 'seoFor') && $event->content->seoFor($event->locale)?->robots_index === false)) {
            return;
        }

        $url = $this->urls->url($event->content, $event->locale);

        if ($url === null) {
            return;
        }

        // Kuyruk: adres → [tür, kimlik, dil]; aynı adres yeniden yazılınca tekilleşir.
        $pending = (array) Cache::get(self::PENDING, []);
        $pending[$url] = [$event->content->getMorphClass(), $event->content->getKey(), $event->locale];
        Cache::put(self::PENDING, $pending, now()->addHour());

        if (Cache::add(self::SCHEDULED, true, now()->addSeconds((int) config('seo.indexnow.window_seconds')))) {
            SubmitIndexNowUrls::dispatch()->delay(now()->addSeconds((int) config('seo.indexnow.window_seconds')));
        }
    }

    /**
     * Biriken adresleri çıkarır ve kuyruğu boşaltır.
     *
     * @return array<string, array{0: string, 1: int|string, 2: string}>
     */
    public function drain(): array
    {
        $pending = (array) Cache::pull(self::PENDING, []);
        Cache::forget(self::SCHEDULED);

        return $pending;
    }

    /**
     * Gönderilemeyen adresleri kuyruğa geri koyar (sonraki denemede yeniden gönderilir).
     *
     * @param  array<string, array{0: string, 1: int|string, 2: string}>  $items
     */
    public function requeue(array $items): void
    {
        Cache::put(self::PENDING, [...(array) Cache::get(self::PENDING, []), ...$items], now()->addHour());
    }

    /**
     * Bildirilen içeriklerin SEO satırına bildirim anını yazar.
     *
     * @param  array<string, array{0: string, 1: int|string, 2: string}>  $items
     */
    public function markPinged(array $items): void
    {
        foreach ($items as [$type, $id, $locale]) {
            SeoMeta::query()->where('seoable_type', $type)->where('seoable_id', $id)->where('locale', $locale)->update(['index_now_pinged_at' => now()]);
        }
    }
}
